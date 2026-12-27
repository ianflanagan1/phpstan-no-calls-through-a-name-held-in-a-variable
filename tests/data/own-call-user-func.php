<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\OwnCallUserFunc;

function call_user_func(string $handler): string
{
    return $handler;
}

function dispatch(string $handler): string
{
    return call_user_func($handler);
}
