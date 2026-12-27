<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\FirstClassCallables;

use Closure;

function byName(string $handler, Closure $closure): void
{
    $fromName = $handler(...);
    $fromClosure = $closure(...);
    $fromFunction = strlen(...);
}
