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
