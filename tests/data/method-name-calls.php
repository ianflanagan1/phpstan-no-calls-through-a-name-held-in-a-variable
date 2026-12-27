<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\MethodNameCalls;

final class Order
{
    public function save(): void
    {
    }

    public function delete(): void
    {
    }

    public static function create(): self
    {
        return new self();
    }
}

function byName(Order $order, ?Order $maybe, string $action, bool $remove): void
{
    $order->$action();
    $maybe?->$action();
    $order->{'save'}();
    $order->{$action . 'All'}();
    $known = $remove ? 'delete' : 'save';
    $order->$known();
    Order::$action();
    $make = 'create';
    Order::$make();
    $order->$action(...);
}
