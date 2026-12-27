<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\SomePackage;

final class Sorter
{
    /**
     * @param list<int> $items
     * @return list<int>
     */
    public function sort(array $items, callable $compare): array
    {
        return $items;
    }

    /**
     * @param list<int> $items
     * @return list<int>
     */
    public static function sortStatic(array $items, callable $compare): array
    {
        return $items;
    }
}

/**
 * A class a package calls by a method it names, though its objects can be called as functions too
 */
final class Constraint
{
    public function __invoke(int $item): bool
    {
        return $this->evaluate($item);
    }

    public function evaluate(int $item): bool
    {
        return $item > 0;
    }
}

final class Checker
{
    public function check(int $item, Constraint $constraint): bool
    {
        return $constraint->evaluate($item);
    }

    public function checkIfGiven(int $item, ?Constraint $constraint): bool
    {
        return $constraint === null || $constraint->evaluate($item);
    }

    public function checkEither(int $item, Constraint|callable $constraint): bool
    {
        return $constraint instanceof Constraint ? $constraint->evaluate($item) : (bool) $constraint($item);
    }

    /** @param callable&object $constraint */
    public function call(int $item, object $constraint): bool
    {
        return (bool) $constraint($item);
    }
}
