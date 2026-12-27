<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests;

use IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\NoMethodCallablesThroughANameHeldInAVariableRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoMethodCallablesThroughANameHeldInAVariableRule>
 */
class NoMethodCallablesThroughANameHeldInAVariableRuleTest extends RuleTestCase
{
    public function test_a_first_class_callable_of_a_method_named_by_a_value_is_reported_but_not_one_of_a_method_named_in_the_code(): void
    {
        $this->analyse([__DIR__ . '/data/first-class-callables.php'], [
            [
                '`$order->$action(...)` makes a `Closure` of the method named by `$action` (`string`), which PHPStan can\'t follow to a declaration.',
                26,
                'Match an enum to each method call, with no default arm (`Action::Save => $order->save()`).',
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
        return self::getContainer()->getByType(NoMethodCallablesThroughANameHeldInAVariableRule::class);
    }
}
