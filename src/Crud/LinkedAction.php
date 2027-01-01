<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Crud;

use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStanEasyAdmin\Ast\Chain;
use PHPStanEasyAdmin\Ast\Chains;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * An action of a controller, with its name and the method of the controller that it runs, if they are known.
 */
final class LinkedAction
{
    private function __construct(public readonly Chain $chain, public readonly ?string $name, public readonly ?string $method, public readonly int $line) {}

    /**
     * @return list<self>
     */
    public static function in(Stmt\ClassLike $class, Scope $scope): array
    {
        $actions = [];
        foreach (Chains::in($class) as $chain) {
            if ('new' !== $chain->method || EasyAdmin::ACTION !== $scope->resolveName($chain->class)) {
                continue;
            }
            $link = $chain->call('linkToCrudAction');
            $method = null !== $link ? Text::of(Chain::argument($link, 0, 'crudActionName'), $scope) : null;
            $actions[] = new self($chain, Text::of(Chain::argument($chain->start, 0, 'name'), $scope), $method, null !== $link ? $link->name->getStartLine() : $chain->start->getStartLine());
        }

        return $actions;
    }
}
