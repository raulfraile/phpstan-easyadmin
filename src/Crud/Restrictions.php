<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Crud;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\Collector\ActionUseCollector;

/**
 * Actions with a permission or disabled in a controller.
 */
final class Restrictions
{
    /**
     * @return array<string, array{string, int}> method and line, by action
     */
    public static function in(Stmt\ClassLike $class, Scope $scope): array
    {
        $restrictions = [];
        foreach ((new NodeFinder())->findInstanceOf($class->getMethods(), Expr\MethodCall::class) as $call) {
            if (!$call->name instanceof Node\Identifier || !in_array($call->name->toLowerString(), ['setpermission', 'setpermissions', 'disable'], true)) {
                continue;
            }
            foreach (ActionUseCollector::names($call, $scope) as $expression) {
                $name = Text::of($expression, $scope);
                if (null !== $name) {
                    $restrictions[$name] = [$call->name->name, $expression->getStartLine()];
                }
            }
        }

        return $restrictions;
    }
}
