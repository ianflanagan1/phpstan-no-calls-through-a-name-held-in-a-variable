<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests;

use IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\NoCallsThroughANameHeldInAVariableRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoCallsThroughANameHeldInAVariableRule>
 */
class NoCallsThroughANameHeldInAVariableRuleTest extends RuleTestCase
{
    private const string CLOSURE_EXAMPLES = ' such as `strlen(...)` or `$this->handle(...)`.'
        . ' Don\'t pass the name to `Closure::fromCallable()`, which calls through the same name.';

    public function test_a_variable_function_call_is_reported_with_the_type_of_the_name_and_a_tip_for_where_it_comes_from(): void
    {
        $this->analyse([__DIR__ . '/data/variable-function-calls.php'], [
            [
                '`$this->handler` is called by a name it holds (`callable(): mixed`), which PHPStan can\'t follow to a declaration.',
                26,
                'Declare the property `Closure $handler`, and build it from a first-class callable' . self::CLOSURE_EXAMPLES,
            ],
            [
                '`$handler` is called by a name it holds (`string`), which PHPStan can\'t follow to a declaration.',
                32,
                'Declare the parameter `Closure $handler`, and have callers pass a first-class callable' . self::CLOSURE_EXAMPLES,
            ],
            [
                '`$callback` is called by a name it holds (`callable(): mixed`), which PHPStan can\'t follow to a declaration.',
                33,
                'Declare the parameter `Closure $callback`, and have callers pass a first-class callable' . self::CLOSURE_EXAMPLES,
            ],
            [
                '`$anything` is called by a name it holds (`mixed`), which PHPStan can\'t follow to a declaration.',
                34,
                'Declare the parameter `Closure $anything`, and have callers pass a first-class callable' . self::CLOSURE_EXAMPLES,
            ],
            [
                '`$object` (`IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\VariableFunctionCalls\Handler`) is called as a function, which runs its `__invoke()` without naming it.',
                35,
                'Give `IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\VariableFunctionCalls\Handler` a method named for what it does in place of `__invoke()`, and call it by that name, such as `$object->handle()`.'
                    . ' If callers pass different functions, take a `Closure` instead.',
            ],
            [
                '`$name` is called by a name it holds (`\'strlen\'`), which PHPStan can\'t follow to a declaration.',
                41,
                '`$name` is always `\'strlen\'`: call `strlen()` by name.',
            ],
            [
                '`$either` is called by a name it holds (`\'strlen\'|\'trim\'`), which PHPStan can\'t follow to a declaration.',
                43,
                'Make `$either` a `Closure`, built from a first-class callable' . self::CLOSURE_EXAMPLES,
            ],
            [
                '`\'strtoupper\'` is called by a name it holds, which PHPStan can\'t follow to a declaration.',
                44,
                'Call `strtoupper()` by name.',
            ],
        ]);
    }

    public function test_a_method_call_by_a_name_held_in_a_value_is_reported_with_a_match_on_an_enum_or_the_one_method_it_names(): void
    {
        $order = '\\IanFlanagan\\PhpstanRules\\NoCallsThroughANameHeldInAVariable\\Tests\\data\\MethodNameCalls\\Order';

        $this->analyse([__DIR__ . '/data/method-name-calls.php'], [
            [
                '`$order->$action()` calls the method named by `$action` (`string`), which PHPStan can\'t follow to a declaration.',
                25,
                'Match an enum to each method call, with no default arm (`Action::Save => $order->save()`).',
            ],
            [
                '`$maybe?->$action()` calls the method named by `$action` (`string`), which PHPStan can\'t follow to a declaration.',
                26,
                'Match an enum to each method call, with no default arm (`Action::Save => $maybe?->save()`).',
            ],
            [
                '`$order->{\'save\'}()` calls the method named by `\'save\'`, which PHPStan can\'t follow to a declaration.',
                27,
                'Call `$order->save()`.',
            ],
            [
                '`$order->{$action . \'All\'}()` calls the method named by `$action . \'All\'` (`non-falsy-string`), which PHPStan can\'t follow to a declaration.',
                28,
                'Match an enum to each method call, with no default arm (`Action::Save => $order->save()`).',
            ],
            [
                '`$order->$known()` calls the method named by `$known` (`\'delete\'|\'save\'`), which PHPStan can\'t follow to a declaration.',
                30,
                'Match an enum to each method call, with no default arm: `Action::Delete => $order->delete()`, `Action::Save => $order->save()`.',
            ],
            [
                '`' . $order . '::$action()` calls the static method named by `$action` (`string`), which PHPStan can\'t follow to a declaration.',
                31,
                'Match an enum to each method call, with no default arm (`Action::Save => ' . $order . '::save()`).',
            ],
            [
                '`' . $order . '::$make()` calls the static method named by `$make` (`\'create\'`), which PHPStan can\'t follow to a declaration.',
                33,
                '`$make` is always `\'create\'`: call `' . $order . '::create()`.',
            ],
        ]);
    }

    public function test_new_and_a_static_call_on_a_class_named_by_a_value_are_reported_with_the_classes_it_can_name(): void
    {
        $namespace = '\\IanFlanagan\\PhpstanRules\\NoCallsThroughANameHeldInAVariable\\Tests\\data\\ClassNameCalls\\';
        $order = $namespace . 'Order';
        $invoice = $namespace . 'Invoice';
        $orderValue = substr($order, 1);
        // PHPStan writes a string's backslashes doubled when it describes its type
        $orderString = str_replace('\\', '\\\\', $orderValue);
        $invoiceString = str_replace('\\', '\\\\', substr($invoice, 1));
        $callersSupply = ' If callers supply the classes, take an instance, or a factory `Closure`, built by the entrypoint.';

        $this->analyse([__DIR__ . '/data/class-name-calls.php'], [
            [
                '`new $class()` builds the class named by `$class` (`string`), which PHPStan can\'t follow to a declaration.',
                25,
                'If this code knows every class, match an enum to `new A()`, `new B()`, with no default arm.' . $callersSupply,
            ],
            [
                '`new ($class . \'Factory\')()` builds the class named by `$class . \'Factory\'` (`non-falsy-string`), which PHPStan can\'t follow to a declaration.',
                26,
                'If this code knows every class, match an enum to `new A()`, `new B()`, with no default arm.' . $callersSupply,
            ],
            [
                '`$class::create()` calls a static method of the class named by `$class` (`string`), which PHPStan can\'t follow to a declaration.',
                27,
                'If this code knows every class, match an enum to `A::create()`, `B::create()`, with no default arm.' . $callersSupply,
            ],
            [
                '`new $known()` builds the class named by `$known` (`\'' . $orderString . '\'`), which PHPStan can\'t follow to a declaration.',
                29,
                '`$known` is always `\'' . $orderString . '\'`: write `new ' . $order . '()`.',
            ],
            [
                '`$known::create()` calls a static method of the class named by `$known` (`\'' . $orderString . '\'`), which PHPStan can\'t follow to a declaration.',
                30,
                '`$known` is always `\'' . $orderString . '\'`: write `' . $order . '::create()`.',
            ],
            [
                '`new $either()` builds the class named by `$either` (`\'' . $invoiceString . '\'|\'' . $orderString . '\'`), which PHPStan can\'t follow to a declaration.',
                32,
                'This code knows every class: match an enum to `new ' . $invoice . '()`, `new ' . $order . '()`, with no default arm.',
            ],
            [
                '`$order::create()` calls a static method of whatever class `$order` has (`' . $orderValue . '`), not a class named in the code.',
                33,
                '`$order` is always `' . $orderValue . '`: write `' . $order . '::create()`.',
            ],
            [
                '`$class::$method()` calls a static method of the class named by `$class` (`string`), which PHPStan can\'t follow to a declaration.',
                34,
                'If this code knows every class, match an enum to `A::$method()`, `B::$method()`, with no default arm.' . $callersSupply,
            ],
            [
                '`$class::$method()` calls the static method named by `$method` (`string`), which PHPStan can\'t follow to a declaration.',
                34,
                'Match an enum to each method call, with no default arm (`Action::Save => $class::save()`).',
            ],
        ]);
    }

    public function test_call_user_func_through_a_name_is_reported_but_not_with_a_closure_or_a_literal(): void
    {
        $invokable = 'IanFlanagan\\PhpstanRules\\NoCallsThroughANameHeldInAVariable\\Tests\\data\\CallUserFunc\\Invokable';
        $then = static fn (string $function): string => sprintf(' Then call `$handler()` itself in place of `%s()`.', $function);

        $this->analyse([__DIR__ . '/data/call-user-func.php'], [
            [
                '`call_user_func()` calls `$handler` by a name it holds (`string`), which PHPStan can\'t follow to a declaration.',
                24,
                'Declare the parameter `Closure $handler`, and have callers pass a first-class callable' . self::CLOSURE_EXAMPLES . $then('call_user_func'),
            ],
            [
                '`call_user_func_array()` calls `$callback` by a name it holds (`callable(): mixed`), which PHPStan can\'t follow to a declaration.',
                25,
                'Declare the parameter `Closure $callback`, and have callers pass a first-class callable' . self::CLOSURE_EXAMPLES
                    . ' Then call `$callback()` itself in place of `call_user_func_array()`.',
            ],
            [
                '`call_user_func()` calls `$handler` by a name it holds (`string`), which PHPStan can\'t follow to a declaration.',
                26,
                'Declare the parameter `Closure $handler`, and have callers pass a first-class callable' . self::CLOSURE_EXAMPLES . $then('call_user_func'),
            ],
            [
                '`call_user_func()` calls `$handler` by a name it holds (`string`), which PHPStan can\'t follow to a declaration.',
                27,
                'Declare the parameter `Closure $handler`, and have callers pass a first-class callable' . self::CLOSURE_EXAMPLES . $then('call_user_func'),
            ],
            [
                '`call_user_func()` calls `$handler` by a name it holds (`string`), which PHPStan can\'t follow to a declaration.',
                28,
                'Declare the parameter `Closure $handler`, and have callers pass a first-class callable' . self::CLOSURE_EXAMPLES . $then('call_user_func'),
            ],
            [
                '`call_user_func()` takes the function it calls from the unpacked `$arguments`, which PHPStan can\'t follow to a declaration.',
                29,
                'Take the function as a `Closure` of its own, and call it directly with the rest unpacked (`$handler(...$arguments)`).',
            ],
            [
                '`call_user_func()` calls `$name` by a name it holds (`\'strlen\'`), which PHPStan can\'t follow to a declaration.',
                31,
                '`$name` is always `\'strlen\'`: call `strlen()` by name.',
            ],
            [
                '`call_user_func()` calls `$object` (`' . $invokable . '`) as a function, which runs its `__invoke()` without naming it.',
                32,
                'Give `' . $invokable . '` a method named for what it does in place of `__invoke()`, and call it by that name, such as `$object->handle()`.'
                    . ' If callers pass different functions, take a `Closure` instead.',
            ],
        ]);
    }

    public function test_closure_from_callable_through_a_name_is_reported_but_not_with_a_closure_or_a_literal(): void
    {
        $message = static fn (string $callee, string $type): string => sprintf(
            '`Closure::fromCallable()` makes a `Closure` from a name `%s` holds (`%s`), which PHPStan can\'t follow to a declaration.',
            $callee,
            $type,
        );
        $drop = ' Then drop `Closure::fromCallable()`, which a `Closure` doesn\'t need.';
        $handler = 'IanFlanagan\\PhpstanRules\\NoCallsThroughANameHeldInAVariable\\Tests\\data\\ClosureFromCallable\\Handler';

        $this->analyse([__DIR__ . '/data/closure-from-callable.php'], [
            [
                $message('$handler', 'string'),
                18,
                'Declare the parameter `Closure $handler`, and have callers pass a first-class callable such as `strlen(...)` or `$this->handle(...)`.' . $drop,
            ],
            [
                $message('$name', "'strlen'"),
                20,
                '`$name` is always `\'strlen\'`: pass `strlen(...)`.',
            ],
            [
                $message('$either', "'strlen'|'trim'"),
                22,
                'Make `$either` a `Closure`, built from a first-class callable such as `strlen(...)` or `$this->handle(...)`.' . $drop,
            ],
            [
                $message('$handler', 'string'),
                23,
                'Declare the parameter `Closure $handler`, and have callers pass a first-class callable such as `strlen(...)` or `$this->handle(...)`.' . $drop,
            ],
            [
                '`Closure::fromCallable()` makes a `Closure` from `$object` (`' . $handler . '`), which runs its `__invoke()` without naming it.',
                24,
                'Give `' . $handler . '` a method named for what it does in place of `__invoke()`, and pass that method, such as `$object->handle(...)`.'
                    . ' If callers pass different functions, take a `Closure` instead.',
            ],
        ]);
    }

    public function test_a_name_passed_to_a_callable_parameter_of_php_or_a_package_is_reported_but_not_a_closure_a_literal_or_null(): void
    {
        $message = static fn (string $function, string $callee, string $type): string => sprintf(
            '`%s()` calls `%s` by a name it holds (`%s`), which PHPStan can\'t follow to a declaration.',
            $function,
            $callee,
            $type,
        );
        $parameterTip = static fn (string $parameter): string => sprintf(
            'Declare the parameter `Closure $%s`, and have callers pass a first-class callable',
            $parameter,
        ) . self::CLOSURE_EXAMPLES;
        $sorter = 'IanFlanagan\\PhpstanRules\\NoCallsThroughANameHeldInAVariable\\Tests\\data\\SomePackage\\Sorter';

        $this->analyse([__DIR__ . '/data/callable-arguments.php'], [
            [$message('usort', '$compare', 'string'), 27, $parameterTip('compare')],
            [$message('array_map', '$callback', 'callable(): mixed'), 28, $parameterTip('callback')],
            [$message('array_filter', '$compare', 'string'), 29, $parameterTip('compare')],
            [$message($sorter . '::sort', '$compare', 'string'), 30, $parameterTip('compare')],
            [$message($sorter . '::sort', '$compare', 'string'), 31, $parameterTip('compare')],
            [$message($sorter . '::sortStatic', '$compare', 'string'), 32, $parameterTip('compare')],
            [$message('CallbackFilterIterator::__construct', '$compare', 'string'), 33, $parameterTip('compare')],
            [$message('usort', '$name', "'strcmp'"), 35, '`$name` is always `\'strcmp\'`: pass `strcmp(...)`.'],
        ]);
    }

    public function test_an_object_passed_to_a_packages_parameter_typed_as_its_class_is_allowed_though_the_class_has_invoke_but_not_one_passed_as_a_callable(): void
    {
        $package = 'IanFlanagan\\PhpstanRules\\NoCallsThroughANameHeldInAVariable\\Tests\\data\\SomePackage';

        $this->analyse([__DIR__ . '/data/invokable-class-arguments.php'], [
            [
                sprintf('`%s\Checker::checkEither()` calls `$name` by a name it holds (`string`), which PHPStan can\'t follow to a declaration.', $package),
                14,
                'Declare the parameter `Closure $name`, and have callers pass a first-class callable' . self::CLOSURE_EXAMPLES,
            ],
            [
                sprintf('`%1$s\Checker::call()` calls `$constraint` (`%1$s\Constraint`) as a function, which runs its `__invoke()` without naming it.', $package),
                15,
                sprintf('Give `%s\Constraint` a method named for what it does in place of `__invoke()`, and pass that method, such as `$constraint->handle(...)`. If callers pass different functions, take a `Closure` instead.', $package),
            ],
        ]);
    }

    public function test_a_function_of_this_project_named_call_user_func_is_allowed(): void
    {
        $this->analyse([__DIR__ . '/data/own-call-user-func.php'], []);
    }

    public function test_a_closure_new_static_and_a_static_call_by_name_are_allowed(): void
    {
        $this->analyse([__DIR__ . '/data/allowed.php'], []);
    }

    /**
     * @return list<string>
     */
    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../rules.neon'];
    }

    /**
     * The rule as rules.neon registers it, built by PHPStan's container as a project's would be
     */
    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoCallsThroughANameHeldInAVariableRule::class);
    }
}
