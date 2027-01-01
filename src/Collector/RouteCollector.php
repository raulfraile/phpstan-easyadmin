<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Collector;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassNode;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\Crud\Guards;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * Routes of Symfony in the project: name, method that runs, and whether anyone in the backend may open it, because it
 * checks the permission or is a public page.
 *
 * @implements Collector<InClassNode, list<array{string, string, bool}>>
 */
final class RouteCollector implements Collector
{
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        $class = $node->getOriginalNode();
        $prefixes = self::names($class->attrGroups, $scope);
        $routes = [];
        foreach ($class->getMethods() as $method) {
            $names = self::names($method->attrGroups, $scope);
            if ('__invoke' === $method->name->toLowerString() && [] === $names) {
                $names = $prefixes;
            } else {
                $names = array_map(static fn(string $name): string => ($prefixes[0] ?? '').$name, $names);
            }
            foreach ($names as $name) {
                $routes[] = [$name, $node->getClassReflection()->getDisplayName().'::'.$method->name->name.'()', Guards::checksPermission($class, $method, $scope) || Guards::needsToken($class, $method)
                    || !(self::isOfBackend($name.' '.$node->getClassReflection()->getName()) || $node->getClassReflection()->implementsInterface(EasyAdmin::CONTROLLER) || Guards::changesData($class, $method))];
            }
        }

        return [] === $routes ? null : $routes;
    }

    private static function isOfBackend(string $name): bool
    {
        return 1 === preg_match('/admin|back_?(?:end|office)/i', $name);
    }

    /**
     * @param array<Node\AttributeGroup> $groups
     *
     * @return list<string>
     */
    private static function names(array $groups, Scope $scope): array
    {
        $names = [];
        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                if (!in_array($attribute->name->toString(), ['Symfony\Component\Routing\Attribute\Route', 'Symfony\Component\Routing\Annotation\Route'], true)) {
                    continue;
                }
                foreach ($attribute->args as $position => $argument) {
                    if (null !== $argument->name ? 'name' === $argument->name->name : 1 === $position) {
                        $name = Text::of($argument->value, $scope);
                        if (null !== $name) {
                            $names[] = $name;
                        }
                    }
                }
            }
        }

        return $names;
    }
}
