<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\VariableFunctionCalls;

final class Handler
{
    public function __invoke(): void
    {
    }
}

final class Runner
{
    /** @var callable */
    private $handler;

    public function __construct(callable $handler)
    {
        $this->handler = $handler;
    }

    public function run(): void
    {
        ($this->handler)();
    }
}

function byParameter(string $handler, callable $callback, mixed $anything, Handler $object): void
{
    $handler();
    $callback();
    $anything();
    $object();
}

function byLocal(bool $short): void
{
    $name = 'strlen';
    $name('x');
    $either = $short ? 'strlen' : 'trim';
    $either('x');
    'strtoupper'('x');
}
