<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\ClassNameCalls;

final class Order
{
    public static function create(): self
    {
        return new self();
    }
}

final class Invoice
{
    public static function create(): self
    {
        return new self();
    }
}

function build(string $class, bool $invoice, Order $order, string $method): void
{
    new $class();
    new ($class . 'Factory')();
    $class::create();
    $known = Order::class;
    new $known();
    $known::create();
    $either = $invoice ? Invoice::class : Order::class;
    new $either();
    $order::create();
    $class::$method();
}
