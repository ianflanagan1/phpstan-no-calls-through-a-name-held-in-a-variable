<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoCallsThroughANameHeldInAVariable;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FunctionCallableNode;
use PHPStan\Rules\Rule;

/**
 * Reports a first-class callable made from a name held in a value, such as `$handler(...)`
 *
 * @implements Rule<FunctionCallableNode>
 */
final readonly class NoFunctionCallablesThroughANameHeldInAVariableRule implements Rule
{
    public function __construct(
        private CallsThroughANameHeldInAVariable $calls,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return FunctionCallableNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return $this->calls->functionCall($node->getOriginalNode(), $scope);
    }
}
