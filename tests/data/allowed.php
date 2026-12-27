<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\Allowed;

use Closure;

final class Builder
{
    public function __construct(
        private Closure $handler,
    ) {
    }

    public static function make(Closure $handler): static
    {
        return new static($handler);
    }

    public static function again(Closure $handler): self
    {
        return new self($handler);
    }

    public static function viaStatic(Closure $handler): self
    {
        return static::again($handler);
    }

    public function run(): void
    {
        ($this->handler)();
    }
}

/** @param Closure(int): string $format */
function allowed(Closure $closure, Closure $format): void
{
    $closure();
    $format(1);
    $local = fn (): int => 1;
    $local();
    $first = strlen(...);
    $first('x');
    (fn (): int => 1)();
    strlen('x');
    new Builder($closure);
    Builder::make($closure);
    new class () {
    };
}
