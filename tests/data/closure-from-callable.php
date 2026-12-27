<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\ClosureFromCallable;

use Closure;

final class Handler
{
    public function __invoke(): void
    {
    }
}

function fromName(string $handler, bool $short, Handler $object, Closure $closure): void
{
    Closure::fromCallable($handler);
    $name = 'strlen';
    Closure::fromCallable($name);
    $either = $short ? 'strlen' : 'trim';
    \Closure::fromCallable($either);
    closure::FROMCALLABLE($handler);
    Closure::fromCallable($object);

    Closure::fromCallable($closure);
    Closure::fromCallable('strlen');
    Closure::fromCallable([$object, '__invoke']);
    Closure::fromCallable(strlen(...));
}
