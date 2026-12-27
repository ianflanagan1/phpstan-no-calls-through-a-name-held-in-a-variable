<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\FirstClassCallables;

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

function byName(string $handler, Closure $closure, Order $order, string $action, string $class): void
{
    $fromName = $handler(...);
    $fromClosure = $closure(...);
    $fromFunction = strlen(...);
    $fromMethodName = $order->$action(...);
    $fromMethod = $order->save(...);
    $fromStaticMethodName = Order::$action(...);
    $fromStaticMethod = Order::create(...);
    $fromClassName = $class::create(...);
}
