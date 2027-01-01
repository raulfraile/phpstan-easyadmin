<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Rule;

use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\Crud\LinkedAction;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * linkToCrudAction() with a method that cannot be run.
 */
final class LinkedMethodRule extends ControllerRule
{
    public function __construct(private EasyAdmin $easyAdmin, private bool $unknownAction, private bool $missingRoute) {}

    protected function check(Stmt\ClassLike $node, ClassReflection $class, Scope $scope): array
    {
        // The classes that extend an abstract one may have the method
        if ($class->isAbstract()) {
            return [];
        }

        $errors = [];
        foreach (LinkedAction::in($node, $scope) as $action) {
            $name = $action->method;
            if (null === $name || in_array($name, EasyAdmin::BUILT_IN_ACTIONS, true) || $action->chain->has('setController')) {
                continue;
            }
            if (!$class->hasNativeMethod($name) || !$class->getNativeMethod($name)->isPublic()) {
                if ($this->unknownAction) {
                    $methods = [];
                    foreach ($class->getNativeReflection()->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                        if ($method->getDeclaringClass()->getName() === $class->getName()) {
                            $methods[] = $method->getName();
                        }
                    }
                    $errors[] = self::error(
                        'unknownAction',
                        $action->line,
                        sprintf('The action links to %s::%s(), that %s.', $class->getDisplayName(), $name, $class->hasNativeMethod($name) ? 'is not public' : 'does not exist'),
                        'The page fails.'.($class->hasNativeMethod($name) ? '' : Text::suggestion($name, $methods)),
                        'actions.html',
                    );
                }
            } elseif ($this->missingRoute && $this->easyAdmin->needsAdminRoute() && [] === $class->getNativeReflection()->getMethod($name)->getAttributes(EasyAdmin::ADMIN_ROUTE)) {
                $errors[] = self::error(
                    'missingRoute',
                    $action->line,
                    sprintf('The action links to %s::%s(), that does not have the attribute #[AdminRoute].', $class->getDisplayName(), $name),
                    'Since EasyAdmin 5, the page fails without it.',
                    'actions.html',
                );
            }
        }

        return $errors;
    }
}
