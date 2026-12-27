<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\MethodCallableNode;
use PHPStan\Rules\Rule;

/**
 * Reports a first-class callable made from a name held in a value, such as `$order->$action(...)`
 *
 * @implements Rule<MethodCallableNode>
 */
final readonly class NoMethodCallablesThroughANameHeldInAVariableRule implements Rule
{
    public function __construct(
        private CallsThroughANameHeldInAVariable $calls,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return MethodCallableNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return $this->calls->methodCall($node->getOriginalNode(), $scope);
    }
}
