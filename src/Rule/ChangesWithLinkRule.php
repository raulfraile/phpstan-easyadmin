<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Rule;

use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStanEasyAdmin\Crud\Guards;
use PHPStanEasyAdmin\Crud\LinkedAction;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * Custom actions that change data with a plain link, so any other website can run them in the browser of the administrator.
 */
final class ChangesWithLinkRule extends ControllerRule
{
    protected function check(Stmt\ClassLike $node, ClassReflection $class, Scope $scope): array
    {
        $errors = [];
        foreach (LinkedAction::in($node, $scope) as $action) {
            $method = null !== $action->method && !in_array($action->method, EasyAdmin::BUILT_IN_ACTIONS, true) ? $node->getMethod($action->method) : null;
            // EasyAdmin sends the batch actions as a form, with a token
            if (null === $method || $action->chain->isShared || $action->chain->has('renderAsForm', 'displayAsForm', 'createAsBatchAction') || self::isBatch($method)
                || !Guards::changesData($node, $method) || Guards::checksOrigin($node, $method, $scope)) {
                continue;
            }
            $errors[] = self::error(
                'changesWithLink',
                $action->line,
                sprintf('The action "%s" is a link, but %s() changes data: another website could run it in the browser of an administrator.', $action->name ?? $method->name->name, $method->name->name),
                'Call renderAsForm(), allow only POST in the route, and check a CSRF token.',
                'actions.html',
            );
        }

        return $errors;
    }

    private static function isBatch(Stmt\ClassMethod $method): bool
    {
        foreach ($method->params as $parameter) {
            if ($parameter->type instanceof \PhpParser\Node\Name && 'BatchActionDto' === $parameter->type->getLast()) {
                return true;
            }
        }

        return false;
    }
}
