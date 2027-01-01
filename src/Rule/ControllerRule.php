<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Rule;

use PhpParser\Node;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * A rule for the whole class of a CRUD controller.
 *
 * @implements Rule<InClassNode>
 */
abstract class ControllerRule implements Rule
{
    private const DOCS = 'https://symfony.com/bundles/EasyAdminBundle/current/';

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();

        return $class->implementsInterface(EasyAdmin::CONTROLLER) ? $this->check($node->getOriginalNode(), $class, $scope) : [];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    abstract protected function check(Stmt\ClassLike $node, ClassReflection $class, Scope $scope): array;

    public static function error(string $identifier, int $line, string $message, string $tip, string $page): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier('easyadmin.'.$identifier)
            ->line($line)
            ->tip(trim($tip.' See '.self::DOCS.$page))
            ->build();
    }
}
