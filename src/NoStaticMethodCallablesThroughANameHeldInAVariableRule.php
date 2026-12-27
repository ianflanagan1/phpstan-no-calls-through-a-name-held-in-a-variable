<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\StaticMethodCallableNode;
use PHPStan\Rules\Rule;

/**
 * Reports a first-class callable made from a name held in a value, such as `$class::create(...)`
 *
 * @implements Rule<StaticMethodCallableNode>
 */
final readonly class NoStaticMethodCallablesThroughANameHeldInAVariableRule implements Rule
{
    public function __construct(
        private CallsThroughANameHeldInAVariable $calls,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return StaticMethodCallableNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return $this->calls->staticCall($node->getOriginalNode(), $scope);
    }
}
