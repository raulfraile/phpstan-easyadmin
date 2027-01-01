<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Collector;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Type\ObjectType;
use PHPStanEasyAdmin\Ast\Chain;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * Names of the actions that the configuration mentions: method, name and line.
 *
 * @implements Collector<Expr\MethodCall, list<array{string, string, int}>>
 */
final class ActionUseCollector implements Collector
{
    private const METHODS = ['setpermission', 'setpermissions', 'disable', 'update', 'remove', 'reorder'];

    public function getNodeType(): string
    {
        return Expr\MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        if (!$node->name instanceof Node\Identifier || !in_array($node->name->toLowerString(), self::METHODS, true) || $node->isFirstClassCallable()
            || !(new ObjectType(EasyAdmin::ACTIONS))->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return null;
        }

        $uses = [];
        foreach (self::names($node, $scope) as $expression) {
            $name = Text::of($expression, $scope);
            if (null !== $name) {
                $uses[] = [$node->name->name, $name, $expression->getStartLine()];
            }
        }

        return [] === $uses ? null : $uses;
    }

    /**
     * The expressions with the names in a call such as setPermission('approve', 'ROLE_ADMIN').
     *
     * @return list<Expr>
     */
    public static function names(Expr\MethodCall $call, Scope $scope): array
    {
        $method = $call->name instanceof Node\Identifier ? $call->name->toLowerString() : '';
        if ('disable' === $method) {
            $names = [];
            foreach ($call->getRawArgs() as $argument) {
                if ($argument instanceof Node\Arg && !$argument->unpack) {
                    $names[] = $argument->value;
                }
            }

            return $names;
        }
        if ('setpermissions' === $method || 'reorder' === $method) {
            $array = 'reorder' === $method ? Chain::argument($call, 1, 'orderedActionNames') : Chain::argument($call, 0, 'permissions');
            $names = [];
            foreach ($array instanceof Expr\Array_ ? $array->items : [] as $item) {
                $names[] = 'reorder' === $method ? $item->value : $item->key;
            }

            return array_values(array_filter($names));
        }

        $name = 'setpermission' === $method ? Chain::argument($call, 0, 'actionName') : Chain::argument($call, 1, 'actionName');

        return null !== $name ? [$name] : [];
    }
}
