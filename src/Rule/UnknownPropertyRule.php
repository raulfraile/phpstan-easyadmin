<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStanEasyAdmin\Ast\Chain;
use PHPStanEasyAdmin\Ast\Chains;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\Crud\Entities;
use PHPStanEasyAdmin\EasyAdmin;
use PHPStanEasyAdmin\Entity\Properties;

/**
 * Properties to sort, search or filter that Doctrine does not know, so the query fails.
 */
final class UnknownPropertyRule extends ControllerRule
{
    public function __construct(private ReflectionProvider $reflectionProvider, private Entities $entities, private Properties $properties) {}

    protected function check(Stmt\ClassLike $node, ClassReflection $class, Scope $scope): array
    {
        $entity = $this->entities->of($class);
        if (null === $entity) {
            return [];
        }

        // Its own query may sort by something that the entity does not have
        $hasOwnQuery = $class->hasNativeMethod('createIndexQueryBuilder') && !EasyAdmin::owns($class->getNativeMethod('createIndexQueryBuilder')->getDeclaringClass()->getName());
        $ownQuery = $node->getMethod('createIndexQueryBuilder');
        $hasOwnSearch = $hasOwnQuery && (null === $ownQuery || null === (new NodeFinder())->findFirst($ownQuery->stmts ?? [], static fn(Node $node): bool => $node instanceof Expr\StaticCall
            && $node->name instanceof Node\Identifier && 'createindexquerybuilder' === $node->name->toLowerString()));
        $errors = [];
        foreach ($node->getMethods() as $method) {
            $configured = self::configured($method, $scope);
            foreach ((new NodeFinder())->findInstanceOf([$method], Expr\MethodCall::class) as $call) {
                if (!$call->name instanceof Node\Identifier) {
                    continue;
                }
                $object = $configured[self::root($call)] ?? null;
                $name = $call->name->toLowerString();
                if (EasyAdmin::CRUD === $object && 'setdefaultsort' === $name && !$hasOwnQuery) {
                    foreach (self::items($call, 'sortFieldsAndOrder') as $item) {
                        $errors[] = $this->find($entity, $item->key, $scope, 'sort', 'crud.html');
                    }
                } elseif (EasyAdmin::CRUD === $object && 'setsearchfields' === $name && !$hasOwnSearch) {
                    foreach (self::items($call, 'fieldNames') as $item) {
                        $errors[] = $this->find($entity, $item->value, $scope, 'search', 'crud.html');
                    }
                } elseif (EasyAdmin::FILTERS === $object && 'add' === $name) {
                    $errors[] = $this->find($entity, Chain::argument($call, 0, 'propertyNameOrFilter'), $scope, 'filter', 'filters.html');
                }
            }
        }
        foreach (Chains::in($node) as $chain) {
            $filter = $scope->resolveName($chain->class);
            if ('new' === $chain->method && !$chain->isShared && EasyAdmin::owns($filter) && !$chain->has('setFormTypeOption', 'setFormTypeOptions')
                && $this->reflectionProvider->hasClass($filter) && $this->reflectionProvider->getClass($filter)->implementsInterface(EasyAdmin::FILTER)) {
                $errors[] = $this->find($entity, Chain::argument($chain->start, 0, 'propertyName'), $scope, 'filter', 'filters.html');
            }
        }

        return array_values(array_filter($errors));
    }

    private function find(ClassReflection $entity, ?Expr $expression, Scope $scope, string $use, string $page): ?IdentifierRuleError
    {
        $name = Text::of($expression, $scope);
        $problem = null !== $name ? $this->properties->unmapped($entity, $name, 'search' === $use) : null;
        if (null === $problem || null === $expression) {
            return null;
        }

        return self::error(
            'unknownProperty',
            $expression->getStartLine(),
            $problem->isAssociation
                ? sprintf('Cannot %s by "%s", that is another entity: add one of its fields, such as "%s.id".', $use, $name, $name) : ($problem->exists
                ? sprintf('Cannot %s by "%s": Doctrine does not store "%s" of %s.', $use, $name, $problem->name, $problem->class)
                : sprintf('Cannot %s by "%s": %s does not have "%s".', $use, $name, $problem->class, $problem->name)),
            ('search' === $use ? 'Since EasyAdmin 5.5 it is ignored, so the search finds less than expected. Before, the search fails.' : 'The page fails when it uses it.').($problem->exists ? '' : Text::suggestion($problem->name, $problem->candidates)),
            $page,
        );
    }

    /**
     * Parameters of the method that are configuration objects, and their class.
     *
     * @return array<string, string>
     */
    private static function configured(Stmt\ClassMethod $method, Scope $scope): array
    {
        $configured = [];
        foreach ($method->params as $parameter) {
            if ($parameter->type instanceof Node\Name && $parameter->var instanceof Expr\Variable && is_string($parameter->var->name)) {
                $configured[$parameter->var->name] = $scope->resolveName($parameter->type);
            }
        }
        // $filters = parent::configureFilters($filters)
        foreach ((new NodeFinder())->findInstanceOf([$method], Expr\Assign::class) as $assign) {
            if ($assign->var instanceof Expr\Variable && is_string($assign->var->name) && $assign->expr instanceof Expr\StaticCall) {
                $object = self::parentCall($assign->expr);
                if (null !== $object) {
                    $configured[$assign->var->name] = $object;
                }
            }
        }
        $configured['parent::configurecrud'] = EasyAdmin::CRUD;
        $configured['parent::configurefilters'] = EasyAdmin::FILTERS;

        return $configured;
    }

    private static function parentCall(Expr\StaticCall $call): ?string
    {
        return match ($call->name instanceof Node\Identifier ? $call->name->toLowerString() : '') {
            'configurecrud' => EasyAdmin::CRUD,
            'configurefilters' => EasyAdmin::FILTERS,
            default => null,
        };
    }

    /**
     * The variable, or the call to the parent, where the chain starts.
     */
    private static function root(Expr $node): string
    {
        while ($node instanceof Expr\MethodCall) {
            $node = $node->var;
        }
        if ($node instanceof Expr\StaticCall && $node->name instanceof Node\Identifier) {
            return 'parent::'.$node->name->toLowerString();
        }

        return $node instanceof Expr\Variable && is_string($node->name) ? $node->name : '';
    }

    /**
     * @return list<Node\ArrayItem>
     */
    private static function items(Expr\MethodCall $call, string $name): array
    {
        $array = Chain::argument($call, 0, $name);

        return $array instanceof Expr\Array_ ? array_values($array->items) : [];
    }
}
