<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * Reports a call, or a `new`, whose function, method or class is named by a value rather than in
 * the code, so PHPStan can't follow it to a declaration:
 *
 * ```php
 * $handler();          // $handler is a string, an array, callable, mixed or an invokable object
 * $order->$action();
 * $class::create();
 * new $class();
 * call_user_func($handler);
 * ```
 *
 * A Closure is allowed, and so are `new static`, `new self` and `static::create()`. PHPStan gives
 * a first-class callable such as `$handler(...)` a node of its own, which the rules beside this one
 * read.
 *
 * @implements Rule<CallLike>
 */
final readonly class NoCallsThroughANameHeldInAVariableRule implements Rule
{
    public function __construct(
        private CallsThroughANameHeldInAVariable $calls,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return CallLike::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return match (true) {
            $node instanceof FuncCall => $this->calls->functionCall($node, $scope),
            $node instanceof MethodCall, $node instanceof NullsafeMethodCall => $this->calls->methodCall($node, $scope),
            $node instanceof StaticCall => $this->calls->staticCall($node, $scope),
            $node instanceof New_ => $this->calls->instantiation($node, $scope),
            default => [],
        };
    }
}
