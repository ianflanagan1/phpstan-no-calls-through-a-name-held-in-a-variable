<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\Tests;

use IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable\NoFunctionCallablesThroughANameHeldInAVariableRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoFunctionCallablesThroughANameHeldInAVariableRule>
 */
class NoFunctionCallablesThroughANameHeldInAVariableRuleTest extends RuleTestCase
{
    public function test_a_first_class_callable_from_a_name_is_reported_but_not_one_from_a_closure_or_a_function_named_in_the_code(): void
    {
        $this->analyse([__DIR__ . '/data/first-class-callables.php'], [
            [
                '`$handler(...)` makes a `Closure` from a name `$handler` holds (`string`), which PHPStan can\'t follow to a declaration.',
                23,
                'Declare the parameter `Closure $handler`, and have callers pass a first-class callable such as `strlen(...)` or `$this->handle(...)`.'
                    . ' Don\'t pass the name to `Closure::fromCallable()`, which calls through the same name.',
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
        return self::getContainer()->getByType(NoFunctionCallablesThroughANameHeldInAVariableRule::class);
    }
}
