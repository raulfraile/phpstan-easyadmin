<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Rule;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStanEasyAdmin\Collector\RestrictedLinkCollector;
use PHPStanEasyAdmin\Collector\RouteCollector;

/**
 * EasyAdmin cannot check the permission of an action that opens a route of other controller: it only hides the button.
 *
 * @implements Rule<CollectedDataNode>
 */
final class HiddenRouteRule implements Rule
{
    /**
     * @param list<string> $protectedRoutes names of routes, with "*", that the configuration of Symfony protects
     */
    public function __construct(private array $protectedRoutes) {}

    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $routes = [];
        foreach ($node->get(RouteCollector::class) as $classes) {
            foreach (array_merge(...$classes) as [$name, $method, $isChecked]) {
                $routes[$name] = [$method, $isChecked];
            }
        }

        $errors = [];
        foreach ($node->get(RestrictedLinkCollector::class) as $file => $classes) {
            foreach (array_merge(...$classes) as [$restriction, $action, $line, $route]) {
                if (!isset($routes[$route]) || $routes[$route][1] || $this->isProtected($route)) {
                    continue;
                }
                $errors[] = RuleErrorBuilder::message(sprintf('%s() only hides the button of "%s": the route "%s" can still be opened, and %s does not check any permission.', $restriction, $action, $route, $routes[$route][0]))
                    ->identifier('easyadmin.hiddenOnly')
                    ->file($file)
                    ->line($line)
                    ->tip('Add #[IsGranted] to the controller. If access_control already protects the route, add it to easyadmin.protectedRoutes. See https://symfony.com/bundles/EasyAdminBundle/current/security.html')
                    ->build();
            }
        }

        return $errors;
    }

    private function isProtected(string $route): bool
    {
        foreach ($this->protectedRoutes as $pattern) {
            if (1 === preg_match('/^'.str_replace('\*', '.*', preg_quote($pattern, '/')).'$/', $route)) {
                return true;
            }
        }

        return false;
    }
}
