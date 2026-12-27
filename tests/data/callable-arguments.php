<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\CallableArguments;

use ArrayIterator;
use CallbackFilterIterator;
use Closure;
use IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests\data\SomePackage\Sorter;

final class OwnSorter
{
    /**
     * @param list<int> $items
     * @return list<int>
     */
    public function sort(array $items, callable $compare): array
    {
        return $items;
    }
}

/** @param list<int> $items */
function sort(array $items, string $compare, callable $callback, Sorter $sorter, ?Sorter $maybe): void
{
    usort($items, $compare);
    array_map($callback, $items);
    array_filter($items, callback: $compare);
    $sorter->sort($items, $compare);
    $maybe?->sort($items, $compare);
    Sorter::sortStatic($items, $compare);
    new CallbackFilterIterator(new ArrayIterator($items), $compare);
    $name = 'strcmp';
    usort($items, $name);
}

/** @param list<int> $items */
function allowed(array $items, Closure $closure, ?Closure $maybe, OwnSorter $own, string $compare): void
{
    usort($items, $closure);
    usort($items, strcmp(...));
    usort($items, 'strcmp');
    array_map(null, $items, $items);
    array_map($maybe, $items);
    array_map([$own, 'sort'], $items);
    $own->sort($items, $compare);
    $sort = usort(...);
}
