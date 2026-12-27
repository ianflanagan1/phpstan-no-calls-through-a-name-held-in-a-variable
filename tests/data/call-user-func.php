<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\CallUserFunc;

use Closure;

final class Order
{
    public function save(): void
    {
    }

    public static function create(): self
    {
        return new self();
    }
}

/** @param list<mixed> $arguments */
function dispatch(string $handler, callable $callback, array $arguments, Invokable $object): void
{
    call_user_func($handler, 1);
    call_user_func_array($callback, [1]);
    \call_user_func($handler);
    CALL_USER_FUNC($handler);
    call_user_func(callback: $handler);
    call_user_func(...$arguments);
    $name = 'strlen';
    call_user_func($name, 'x');
    call_user_func($object);
}

function literal(Closure $closure, Order $order): void
{
    call_user_func($closure);
    call_user_func('strlen', 'x');
    call_user_func([$order, 'save']);
    call_user_func([Order::class, 'create']);
    call_user_func(fn (): int => 1);
    call_user_func_array(strlen(...), ['x']);
}

final class Invokable
{
    public function __invoke(): void
    {
    }
}
