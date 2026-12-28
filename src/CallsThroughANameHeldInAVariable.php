<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\Printer\ExprPrinter;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Reflection\ParametersAcceptor;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\VerbosityLevel;

/**
 * Finds a call, or a `new`, whose function, method or class is named by a value rather than in the
 * code, so PHPStan can't follow it to a declaration, and builds the error that says how to name it.
 * The rules hand it the nodes PHPStan gives them.
 */
final readonly class CallsThroughANameHeldInAVariable
{
    private const string IDENTIFIER = 'call.nameInVariable';

    private const string NOT_FROM_CALLABLE = ' Don\'t pass the name to `Closure::fromCallable()`, which calls through the same name.';

    public function __construct(
        private ExprPrinter $printer,
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function functionCall(FuncCall $call, Scope $scope): array
    {
        if ($call->name instanceof Name) {
            return $this->callUserFunc($call, $call->name, $scope);
        }

        if (self::isClosure($call->name, $scope)) {
            return [];
        }

        return [$this->error(
            $call,
            $this->calleeMessage($call->name, $call->isFirstClassCallable(), $scope),
            $this->calleeTip($call->name, $scope, false, self::NOT_FROM_CALLABLE),
        )];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function methodCall(MethodCall|NullsafeMethodCall $call, Scope $scope): array
    {
        // PHPStan reads `$a?->$m()` as a NullsafeMethodCall and again as a MethodCall it marks so
        if ($call->getAttribute('virtualNullsafeMethodCall') === true) {
            return [];
        }

        if ($call->name instanceof Identifier) {
            if ($call->isFirstClassCallable()) {
                return [];
            }

            $method = $scope->getMethodReflection(
                TypeCombinator::removeNull($scope->getType($call->var)),
                $call->name->toString(),
            );

            return $method === null ? [] : $this->methodArguments($method, $call->getArgs(), $scope);
        }

        $target = $this->printer->printExpr($call->var) . ($call instanceof NullsafeMethodCall ? '?->' : '->');

        return [$this->methodNameError($call, $target, 'the method', $call->name, $scope)];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function staticCall(StaticCall $call, Scope $scope): array
    {
        if ($call->class instanceof Name && $call->name instanceof Identifier) {
            return $this->namedStaticCall($call, $call->class, $call->name, $scope);
        }

        $errors = [];

        if ($call->class instanceof Expr) {
            $method = $call->name instanceof Identifier ? $call->name->toString() : $this->methodName($call->name);

            $errors[] = $this->classNameError(
                $call,
                $call->class,
                sprintf('%s::%s%s', $this->operand($call->class), $method, $call->isFirstClassCallable() ? '(...)' : '()'),
                static fn (string $class): string => sprintf('%s::%s()', $class, $method),
                $scope,
            );
        }

        if ($call->name instanceof Expr) {
            $errors[] = $this->methodNameError($call, $this->className($call->class) . '::', 'the static method', $call->name, $scope);
        }

        return $errors;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function namedStaticCall(StaticCall $call, Name $class, Identifier $method, Scope $scope): array
    {
        $className = $scope->resolveName($class);

        if ($call->isFirstClassCallable() || !$this->reflectionProvider->hasClass($className)) {
            return [];
        }

        if (strcasecmp($className, Closure::class) === 0 && $method->toLowerString() === 'fromcallable') {
            return $this->fromCallable($call, $scope);
        }

        $classReflection = $this->reflectionProvider->getClass($className);

        return $classReflection->hasMethod($method->toString())
            ? $this->methodArguments($classReflection->getMethod($method->toString(), $scope), $call->getArgs(), $scope)
            : [];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function fromCallable(StaticCall $call, Scope $scope): array
    {
        $callee = $call->getArgs()[0] ?? null;

        if ($callee === null || self::isLiteralCallable($callee->value) || self::isClosure($callee->value, $scope)) {
            return [];
        }

        return [$this->error(
            $call,
            $scope->getType($callee->value)->isObject()->yes()
                ? sprintf(
                    '`Closure::fromCallable()` makes a `Closure` from %s%s, which runs its `__invoke()` without naming it.',
                    $this->code($callee->value),
                    $this->typeInBrackets($callee->value, $scope),
                )
                : sprintf(
                    '`Closure::fromCallable()` makes a `Closure` from a name %s holds%s, which PHPStan can\'t follow to a declaration.',
                    $this->code($callee->value),
                    $this->typeInBrackets($callee->value, $scope),
                ),
            $this->calleeTip(
                $callee->value,
                $scope,
                true,
                ' Then drop `Closure::fromCallable()`, which a `Closure` doesn\'t need.',
            ),
        )];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function instantiation(New_ $new, Scope $scope): array
    {
        if ($new->class instanceof Name) {
            $className = $scope->resolveName($new->class);

            if (!$this->reflectionProvider->hasClass($className)) {
                return [];
            }

            $class = $this->reflectionProvider->getClass($className);

            return $class->hasConstructor()
                ? $this->methodArguments($class->getConstructor(), $new->getArgs(), $scope)
                : [];
        }

        if (!$new->class instanceof Expr) {
            return [];
        }

        return [$this->classNameError(
            $new,
            $new->class,
            sprintf('new %s()', $this->operand($new->class)),
            static fn (string $class): string => sprintf('new %s()', $class),
            $scope,
        )];
    }

    /**
     * @param Closure(string): string $codeFor the code that names $class in place of $classExpr
     */
    private function classNameError(
        New_|StaticCall $call,
        Expr $classExpr,
        string $shown,
        Closure $codeFor,
        Scope $scope,
    ): IdentifierRuleError {
        $classes = $this->onlyClasses($classExpr, $scope);
        $staticMethod = $call->isFirstClassCallable() ? 'makes a `Closure` of a static method of' : 'calls a static method of';

        return $this->error(
            $call,
            $scope->getType($classExpr)->isObject()->yes()
                ? sprintf(
                    '`%s` %s whatever class %s has%s, not a class named in the code.',
                    $shown,
                    $call instanceof New_ ? 'builds an object of' : $staticMethod,
                    $this->code($classExpr),
                    $this->typeInBrackets($classExpr, $scope),
                )
                : sprintf(
                    '`%s` %s the class named by %s%s, which PHPStan can\'t follow to a declaration.',
                    $shown,
                    $call instanceof New_ ? 'builds' : $staticMethod,
                    $this->code($classExpr),
                    $this->typeInBrackets($classExpr, $scope),
                ),
            match (count($classes)) {
                0 => sprintf(
                    'If this code knows every class, match an enum to `%s`, `%s`, with no default arm.'
                        . ' If callers supply the classes, take an instance, or a factory `Closure`, built by the entrypoint.',
                    $codeFor('A'),
                    $codeFor('B'),
                ),
                1 => $this->always($classExpr, $scope, sprintf('write `%s`.', $codeFor($classes[0]))),
                default => sprintf(
                    'This code knows every class: match an enum to %s, with no default arm.',
                    implode(', ', array_map(static fn (string $class): string => sprintf('`%s`', $codeFor($class)), $classes)),
                ),
            },
        );
    }

    /**
     * The classes $classExpr can name, written in full, where PHPStan knows them all
     *
     * @return list<string>
     */
    private function onlyClasses(Expr $classExpr, Scope $scope): array
    {
        $type = $scope->getType($classExpr);
        $names = $type->isObject()->yes()
            ? $type->getObjectClassNames()
            : array_map(static fn (ConstantStringType $name): string => $name->getValue(), $type->getConstantStrings());

        return array_map(
            fn (string $name): string => $this->reflectionProvider->hasClass($name)
                ? '\\' . $this->reflectionProvider->getClass($name)->getName()
                : $name,
            $names,
        );
    }

    /**
     * An expression as `new`, `::` and a call take it: a variable alone, anything else in brackets
     */
    private function operand(Expr $expr): string
    {
        return $expr instanceof Variable
            ? $this->printer->printExpr($expr)
            : '(' . $this->printer->printExpr($expr) . ')';
    }

    private function methodNameError(
        MethodCall|NullsafeMethodCall|StaticCall $call,
        string $target,
        string $kind,
        Expr $name,
        Scope $scope,
    ): IdentifierRuleError {
        return $this->error(
            $call,
            sprintf(
                '`%s%s%s` %s %s named by %s%s, which PHPStan can\'t follow to a declaration.',
                $target,
                $this->methodName($name),
                $call->isFirstClassCallable() ? '(...)' : '()',
                $call->isFirstClassCallable() ? 'makes a `Closure` of' : 'calls',
                $kind,
                $this->code($name),
                $this->typeInBrackets($name, $scope),
            ),
            $this->methodNameTip($target, $name, $scope),
        );
    }

    /**
     * A method name held in a value, as the call writes it: `$m`, or `{expression}`
     */
    private function methodName(Expr $name): string
    {
        return $name instanceof Variable && is_string($name->name)
            ? '$' . $name->name
            : '{' . $this->printer->printExpr($name) . '}';
    }

    /**
     * A class named in the code, as it would be written in full, or the expression that names it
     */
    private function className(Name|Expr $class): string
    {
        return $class instanceof Name ? $class->toCodeString() : $this->printer->printExpr($class);
    }

    private function methodNameTip(string $target, Expr $name, Scope $scope): string
    {
        $methods = array_map(
            static fn (ConstantStringType $method): string => $method->getValue(),
            $scope->getType($name)->getConstantStrings(),
        );

        if (count($methods) === 1) {
            return $this->always($name, $scope, sprintf('call `%s%s()`.', $target, $methods[0]));
        }

        if ($methods === []) {
            return sprintf('Match an enum to each method call, with no default arm (`Action::Save => %ssave()`).', $target);
        }

        return sprintf(
            'Match an enum to each method call, with no default arm: %s.',
            implode(', ', array_map(
                static fn (string $method): string => sprintf('`Action::%s => %s%s()`', ucfirst($method), $target, $method),
                $methods,
            )),
        );
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function callUserFunc(FuncCall $call, Name $name, Scope $scope): array
    {
        if ($call->isFirstClassCallable() || !$this->reflectionProvider->hasFunction($name, $scope)) {
            return [];
        }

        $reflection = $this->reflectionProvider->getFunction($name, $scope);
        $function = $reflection->getName();

        if (!in_array($function, ['call_user_func', 'call_user_func_array'], true)) {
            return self::isForeign($reflection->isBuiltin(), $reflection->getFileName())
                ? $this->callableArguments($function . '()', $reflection->getVariants(), $call->getArgs(), $scope)
                : [];
        }

        $callee = self::callbackArgument($call);

        if ($callee === null) {
            return [];
        }

        if ($callee->unpack) {
            return [$this->error(
                $call,
                sprintf(
                    '`%s()` takes the function it calls from the unpacked %s, which PHPStan can\'t follow to a declaration.',
                    $function,
                    $this->code($callee->value),
                ),
                sprintf(
                    'Take the function as a `Closure` of its own, and call it directly with the rest unpacked (`$handler(...%s)`).',
                    $this->printer->printExpr($callee->value),
                ),
            )];
        }

        if (self::isLiteralCallable($callee->value) || self::isClosure($callee->value, $scope)) {
            return [];
        }

        return [$this->error(
            $call,
            $scope->getType($callee->value)->isObject()->yes()
                ? sprintf(
                    '`%s()` calls %s%s as a function, which runs its `__invoke()` without naming it.',
                    $function,
                    $this->code($callee->value),
                    $this->typeInBrackets($callee->value, $scope),
                )
                : sprintf(
                    '`%s()` calls %s by a name it holds%s, which PHPStan can\'t follow to a declaration.',
                    $function,
                    $this->code($callee->value),
                    $this->typeInBrackets($callee->value, $scope),
                ),
            $this->calleeTip(
                $callee->value,
                $scope,
                false,
                self::NOT_FROM_CALLABLE . sprintf(' Then call `%s()` itself in place of `%s()`.', $this->operand($callee->value), $function),
            ),
        )];
    }

    /**
     * @param array<Arg> $arguments
     * @return list<IdentifierRuleError>
     */
    private function methodArguments(ExtendedMethodReflection $method, array $arguments, Scope $scope): array
    {
        $class = $method->getDeclaringClass();

        return self::isForeign($class->isBuiltin(), $class->getFileName())
            ? $this->callableArguments(
                sprintf('%s::%s()', $class->getName(), $method->getName()),
                $method->getVariants(),
                $arguments,
                $scope,
            )
            : [];
    }

    /**
     * The arguments that name a function by a value, passed to a parameter of PHP's or a package's that takes
     * one; this project's own callable parameters are no-callable-type's to report
     *
     * @param list<ParametersAcceptor> $variants
     * @param array<Arg> $arguments
     * @return list<IdentifierRuleError>
     */
    private function callableArguments(string $function, array $variants, array $arguments, Scope $scope): array
    {
        $acceptor = ParametersAcceptorSelector::selectFromArgs($scope, $arguments, $variants);
        $errors = [];

        foreach (array_values($arguments) as $position => $argument) {
            if ($argument->unpack) {
                break;
            }

            $parameter = self::parameterFor($acceptor, $position, $argument);

            if ($parameter === null || !self::takesAFunction($parameter->getType())) {
                continue;
            }

            $value = $argument->value;
            $type = $scope->getType($value);
            $closure = new ObjectType(Closure::class);

            if (
                $type->isNull()->yes()
                || self::isLiteralCallable($value)
                || $closure->isSuperTypeOf(TypeCombinator::removeNull($type))->yes()
            ) {
                continue;
            }

            $errors[] = $this->error(
                $argument,
                $type->isObject()->yes()
                    ? sprintf(
                        '`%s` calls %s%s as a function, which runs its `__invoke()` without naming it.',
                        $function,
                        $this->code($value),
                        $this->typeInBrackets($value, $scope),
                    )
                    : sprintf(
                        '`%s` calls %s by a name it holds%s, which PHPStan can\'t follow to a declaration.',
                        $function,
                        $this->code($value),
                        $this->typeInBrackets($value, $scope),
                    ),
                $this->calleeTip($value, $scope, true, self::NOT_FROM_CALLABLE),
            );
        }

        return $errors;
    }

    private static function parameterFor(ParametersAcceptor $acceptor, int $position, Arg $argument): ?ParameterReflection
    {
        $parameters = $acceptor->getParameters();

        if ($argument->name !== null) {
            foreach ($parameters as $parameter) {
                if ($parameter->getName() === $argument->name->toString()) {
                    return $parameter;
                }
            }

            return null;
        }

        $last = $parameters === [] ? null : $parameters[count($parameters) - 1];

        return $parameters[$position] ?? ($acceptor->isVariadic() ? $last : null);
    }

    /**
     * Whether a parameter of this type takes a function a call can name by a value: callable, not a
     * named class. A Closure names no function, and a class with __invoke() is a type of its own,
     * whose object the function may use by any of its methods.
     */
    private static function takesAFunction(Type $type): bool
    {
        $type = TypeCombinator::removeNull($type);

        return $type->isCallable()->yes() && !($type->isObject()->yes() && $type->getObjectClassNames() !== []);
    }

    /**
     * Whether a function or class is PHP's or a package's, by being built in or in a file under vendor/
     */
    private static function isForeign(bool $builtin, ?string $fileName): bool
    {
        return $builtin || ($fileName !== null && str_contains($fileName, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR));
    }

    /**
     * The argument call_user_func() and call_user_func_array() take the function from: named `callback`, or first
     */
    private static function callbackArgument(FuncCall $call): ?Arg
    {
        $arguments = $call->getArgs();

        foreach ($arguments as $argument) {
            if ($argument->name?->toString() === 'callback') {
                return $argument;
            }
        }

        return $arguments !== [] && $arguments[0]->name === null ? $arguments[0] : null;
    }

    /**
     * A function named in the code: a string literal, or an array literal whose method is one (`[$this, 'save']`)
     */
    private static function isLiteralCallable(Expr $callee): bool
    {
        if ($callee instanceof String_) {
            return true;
        }

        return $callee instanceof Array_
            && count($callee->items) === 2
            && !$callee->items[0]->unpack
            && $callee->items[1]->value instanceof String_;
    }

    private function calleeMessage(Expr $callee, bool $firstClassCallable, Scope $scope): string
    {
        $type = $scope->getType($callee);

        if ($type->isObject()->yes()) {
            return sprintf(
                '%s (`%s`) is called as a function, which runs its `__invoke()` without naming it.',
                $this->code($callee),
                $type->describe(VerbosityLevel::precise()),
            );
        }

        if ($firstClassCallable) {
            return sprintf(
                '`%s(...)` makes a `Closure` from a name %s holds%s, which PHPStan can\'t follow to a declaration.',
                $this->printer->printExpr($callee),
                $this->code($callee),
                $this->typeInBrackets($callee, $scope),
            );
        }

        return sprintf(
            '%s is called by a name it holds%s, which PHPStan can\'t follow to a declaration.',
            $this->code($callee),
            $this->typeInBrackets($callee, $scope),
        );
    }

    /**
     * How to name the function $callee holds: called here, or handed on to code that calls it ($handedOn);
     * $closureSuffix follows the advice to make it a Closure
     */
    private function calleeTip(Expr $callee, Scope $scope, bool $handedOn, string $closureSuffix): string
    {
        $functionName = $this->onlyFunctionName($callee, $scope);

        if ($functionName !== null) {
            return $this->always(
                $callee,
                $scope,
                $handedOn ? sprintf('pass `%s(...)`.', $functionName) : sprintf('call `%s()` by name.', $functionName),
            );
        }

        $invokedClass = self::onlyInvokedClass($callee, $scope);

        if ($invokedClass !== null) {
            return sprintf(
                $handedOn
                    ? 'Give `%s` a method named for what it does in place of `__invoke()`, and pass that method, such as `%s->handle(...)`.'
                    : 'Give `%s` a method named for what it does in place of `__invoke()`, and call it by that name, such as `%s->handle()`.',
                $invokedClass,
                $this->printer->printExpr($callee),
            ) . ' If callers pass different functions, take a `Closure` instead.';
        }

        $instruction = match (true) {
            $callee instanceof Variable && is_string($callee->name) && self::isParameter($callee->name, $scope)
                => sprintf(
                    'Declare the parameter `Closure $%s`, and have callers pass a first-class callable',
                    $callee->name,
                ),
            $callee instanceof PropertyFetch && $callee->name instanceof Identifier
                => sprintf(
                    'Declare the property `Closure $%s`, and build it from a first-class callable',
                    $callee->name->toString(),
                ),
            default => sprintf(
                'Make %s a `Closure`, built from a first-class callable',
                $this->code($callee),
            ),
        };

        return $instruction . ' such as `strlen(...)` or `$this->handle(...)`.' . $closureSuffix;
    }

    /**
     * The class of the object $callee always holds, if it is one class
     */
    private static function onlyInvokedClass(Expr $callee, Scope $scope): ?string
    {
        $type = $scope->getType($callee);
        $classNames = $type->getObjectClassNames();

        return $type->isObject()->yes() && count($classNames) === 1 ? $classNames[0] : null;
    }

    /**
     * The function $callee always names, if it names exactly one that exists
     */
    private function onlyFunctionName(Expr $callee, Scope $scope): ?string
    {
        $names = $scope->getType($callee)->getConstantStrings();

        if (count($names) !== 1) {
            return null;
        }

        $name = new Name($names[0]->getValue());

        return $this->reflectionProvider->hasFunction($name, null)
            ? $this->reflectionProvider->getFunction($name, null)->getName()
            : null;
    }

    /**
     * $instruction, after "`$x` is always `'a'`: " where $expr holds the value, or alone where $expr is the literal
     */
    private function always(Expr $expr, Scope $scope, string $instruction): string
    {
        $type = $this->typeUnlessLiteral($expr, $scope);

        return $type === null
            ? ucfirst($instruction)
            : sprintf('%s is always `%s`: %s', $this->code($expr), $type, $instruction);
    }

    /**
     * " (`string`)", naming the type PHPStan gives $expr, or nothing where $expr is the literal
     */
    private function typeInBrackets(Expr $expr, Scope $scope): string
    {
        $type = $this->typeUnlessLiteral($expr, $scope);

        return $type === null ? '' : sprintf(' (`%s`)', $type);
    }

    /**
     * The type PHPStan gives $expr, or null where the code already says it, as a literal does
     */
    private function typeUnlessLiteral(Expr $expr, Scope $scope): ?string
    {
        $type = $scope->getType($expr)->describe(VerbosityLevel::precise());

        return $type === $this->printer->printExpr($expr) ? null : $type;
    }

    private function code(Expr $expr): string
    {
        return sprintf('`%s`', $this->printer->printExpr($expr));
    }

    private static function isClosure(Expr $expr, Scope $scope): bool
    {
        $closure = new ObjectType(Closure::class);

        return $closure->isSuperTypeOf($scope->getType($expr))->yes();
    }

    private static function isParameter(string $name, Scope $scope): bool
    {
        $function = $scope->isInAnonymousFunction()
            ? $scope->getAnonymousFunctionReflection()
            : $scope->getFunction();

        if ($function === null) {
            return false;
        }

        foreach ($function->getParameters() as $parameter) {
            if ($parameter->getName() === $name) {
                return true;
            }
        }

        return false;
    }

    private function error(Node $node, string $message, string $tip): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier(self::IDENTIFIER)
            ->line($node->getStartLine())
            ->tip($tip)
            ->build();
    }
}
