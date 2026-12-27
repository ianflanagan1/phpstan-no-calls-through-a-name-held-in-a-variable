<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests;

use IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\NoStaticMethodCallablesThroughANameHeldInAVariableRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoStaticMethodCallablesThroughANameHeldInAVariableRule>
 */
class NoStaticMethodCallablesThroughANameHeldInAVariableRuleTest extends RuleTestCase
{
    public function test_a_first_class_callable_of_a_static_method_or_class_named_by_a_value_is_reported_but_not_one_named_in_the_code(): void
    {
        $order = '\\IanFlanagan\\PhpstanRules\\NoCallsThroughANameHeldInAVariable\\Tests\\data\\FirstClassCallables\\Order';

        $this->analyse([__DIR__ . '/data/first-class-callables.php'], [
            [
                '`' . $order . '::$action(...)` makes a `Closure` of the static method named by `$action` (`string`), which PHPStan can\'t follow to a declaration.',
                28,
                'Match an enum to each method call, with no default arm (`Action::Save => ' . $order . '::save()`).',
            ],
            [
                '`$class::create(...)` makes a `Closure` of a static method of the class named by `$class` (`string`), which PHPStan can\'t follow to a declaration.',
                30,
                'If this code knows every class, match an enum to `A::create()`, `B::create()`, with no default arm.'
                    . ' If callers supply the classes, take an instance, or a factory `Closure`, built by the entrypoint.',
            ],
        ]);
    }

    /**
     * @return list<string>
     */
    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../rules.neon'];
    }

    /**
     * The rule as rules.neon registers it, built by PHPStan's container as a project's would be
     */
    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoStaticMethodCallablesThroughANameHeldInAVariableRule::class);
    }
}
