<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Collector;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStanEasyAdmin\Ast\Chain;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * Names of the actions of the project, or an empty one if it is only known when the code runs.
 *
 * It includes the names that the project gives to its own helpers, such as $builder->action('translate').
 *
 * @implements Collector<Expr\CallLike, string>
 */
final class ActionNameCollector implements Collector
{
    /** Methods of EasyAdmin that do not create an action */
    private const OTHERS = ['linktocrudaction', 'setaction', 'configureactions', 'generateactionurl'];

    public function getNodeType(): string
    {
        return Expr\CallLike::class;
    }

    public function processNode(Node $node, Scope $scope): ?string
    {
        if ((!$node instanceof Expr\StaticCall && !$node instanceof Expr\MethodCall) || !$node->name instanceof Node\Identifier || $node->isFirstClassCallable()) {
            return null;
        }
        $method = $node->name->toLowerString();
        if (!$node instanceof Expr\StaticCall || !$node->class instanceof Node\Name || !in_array($scope->resolveName($node->class), [EasyAdmin::ACTION, EasyAdmin::ACTION_GROUP], true)) {
            $name = str_contains($method, 'action') && !in_array($method, self::OTHERS, true) ? Text::of(Chain::argument($node, 0, 'name'), $scope) : null;

            return '' !== $name ? $name : null;
        }

        return in_array($method, ['new', 'createasglobalactiongroup'], true) ? Text::of(Chain::argument($node, 0, 'name'), $scope) ?? '' : null;
    }
}
