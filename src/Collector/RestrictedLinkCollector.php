<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Collector;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassNode;
use PHPStanEasyAdmin\Ast\Chain;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\Crud\LinkedAction;
use PHPStanEasyAdmin\Crud\Restrictions;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * Actions with a permission that open a route: method that restricts it, name, line and route.
 *
 * @implements Collector<InClassNode, list<array{string, string, int, string}>>
 */
final class RestrictedLinkCollector implements Collector
{
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        if (!$node->getClassReflection()->implementsInterface(EasyAdmin::CONTROLLER)) {
            return null;
        }
        $restricted = Restrictions::in($node->getOriginalNode(), $scope);
        if ([] === $restricted) {
            return null;
        }

        $links = [];
        foreach (LinkedAction::in($node->getOriginalNode(), $scope) as $action) {
            $route = self::route($action->chain, $scope);
            if (null !== $action->name && null !== $route && isset($restricted[$action->name])) {
                $links[] = [$restricted[$action->name][0], $action->name, $restricted[$action->name][1], $route];
            }
        }

        return [] === $links ? null : $links;
    }

    /**
     * The route of linkToRoute('name'), or of the only generateUrl('name') in linkToUrl().
     */
    private static function route(Chain $chain, Scope $scope): ?string
    {
        $link = $chain->call('linkToRoute');
        if (null !== $link) {
            return Text::of(Chain::argument($link, 0, 'routeName'), $scope);
        }
        $link = $chain->call('linkToUrl');
        $url = null !== $link ? Chain::argument($link, 0, 'url') : null;
        if (null === $url) {
            return null;
        }
        $calls = (new NodeFinder())->find([$url], static fn(Node $node): bool => $node instanceof Expr\MethodCall && $node->name instanceof Node\Identifier
            && in_array($node->name->toLowerString(), ['generateurl', 'generate'], true));

        return 1 === count($calls) && $calls[0] instanceof Expr\MethodCall ? Text::of(Chain::argument($calls[0], 0, 'name') ?? Chain::argument($calls[0], 0, 'route'), $scope) : null;
    }
}
