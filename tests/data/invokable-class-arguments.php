<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\InvokableClassArguments;

use IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\SomePackage\Checker;
use IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\SomePackage\Constraint;

function check(Checker $checker, Constraint $constraint, string $name): void
{
    $checker->check(1, $constraint);
    $checker->checkIfGiven(1, $constraint);
    $checker->checkEither(1, $name);
    $checker->call(1, $constraint);
}
