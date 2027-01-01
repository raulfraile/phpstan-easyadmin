<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Rule;

use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStanEasyAdmin\Crud\Guards;
use PHPStanEasyAdmin\Crud\LinkedAction;
use PHPStanEasyAdmin\Crud\Restrictions;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * Before 4.29.17 and 5.10.0, the permission of a custom action only hides its button.
 */
final class HiddenActionRule extends ControllerRule
{
    public function __construct(private EasyAdmin $easyAdmin) {}

    protected function check(Stmt\ClassLike $node, ClassReflection $class, Scope $scope): array
    {
        if ($this->easyAdmin->checksCustomActions()) {
            return [];
        }

        $restricted = Restrictions::in($node, $scope);
        $errors = [];
        foreach (LinkedAction::in($node, $scope) as $action) {
            $method = null !== $action->method && !in_array($action->method, EasyAdmin::BUILT_IN_ACTIONS, true) ? $node->getMethod($action->method) : null;
            if (null === $action->name || null === $method || !isset($restricted[$action->name]) || Guards::checksPermission($node, $method, $scope) || Guards::needsToken($node, $method)) {
                continue;
            }
            $errors[] = self::error(
                'hiddenOnly',
                $restricted[$action->name][1],
                sprintf('%s() only hides the button of "%s": anyone in the backend who knows its URL can still run %s().', $restricted[$action->name][0], $action->name, $method->name->name),
                'Add #[IsGranted] to the method, or update EasyAdmin to 4.29.17, 5.10.0 or later.',
                'security.html',
            );
        }

        return $errors;
    }
}
