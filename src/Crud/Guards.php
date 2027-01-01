<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Crud;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;

/**
 * What a method of a controller does to protect itself.
 */
final class Guards
{
    private const ATTRIBUTES = ['isgranted', 'security'];
    private const PERMISSION_CALLS = ['denyaccessunlessgranted', 'isgranted', 'createaccessdeniedexception', 'decide'];
    private const CSRF_CALLS = ['iscsrftokenvalid', 'istokenvalid', 'handlerequest'];

    public static function checksPermission(Stmt\ClassLike $class, Stmt\ClassMethod $method, Scope $scope): bool
    {
        foreach ([...$class->attrGroups, ...$method->attrGroups] as $group) {
            foreach ($group->attrs as $attribute) {
                if (in_array(strtolower($attribute->name->getLast()), self::ATTRIBUTES, true)) {
                    return true;
                }
            }
        }
        foreach (self::code($class, $method) as $code) {
            if (self::callsAny($code, self::PERMISSION_CALLS) || null !== (new NodeFinder())->findFirst($code->stmts ?? [], static fn(Node $node): bool => $node instanceof Expr\New_
                && $node->class instanceof Node\Name && str_contains(strtolower($node->class->getLast()), 'accessdenied'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the method needs a token, that only who sees the button has.
     */
    public static function needsToken(Stmt\ClassLike $class, Stmt\ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (str_contains(strtolower($attribute->name->getLast()), 'csrf')) {
                    return true;
                }
            }
        }
        foreach (self::code($class, $method) as $code) {
            if (self::callsAny($code, ['iscsrftokenvalid', 'istokenvalid'])) {
                return true;
            }
        }

        return false;
    }

    public static function checksOrigin(Stmt\ClassLike $class, Stmt\ClassMethod $method, Scope $scope): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $name = strtolower($attribute->name->getLast());
                if (str_contains($name, 'csrf') || (in_array($name, ['route', 'adminroute', 'adminaction'], true) && self::isOnlyPost($attribute, $scope))) {
                    return true;
                }
            }
        }
        foreach (self::code($class, $method) as $code) {
            if (self::callsAny($code, self::CSRF_CALLS) || null !== (new NodeFinder())->findFirst($code->stmts ?? [], static fn(Node $node): bool => $node instanceof Expr\MethodCall
                && $node->name instanceof Node\Identifier && in_array($node->name->toLowerString(), ['ismethod', 'getmethod'], true))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the method saves or deletes with the entity manager.
     */
    public static function changesData(Stmt\ClassLike $class, Stmt\ClassMethod $method): bool
    {
        foreach (self::code($class, $method) as $code) {
            if (self::callsAny($code, ['flush'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * The method, and the ones of the same class that it calls.
     *
     * @return list<Stmt\ClassMethod>
     */
    private static function code(Stmt\ClassLike $class, Stmt\ClassMethod $method): array
    {
        $found = [$method->name->toLowerString() => $method];
        $pending = [$method];
        while (null !== $current = array_pop($pending)) {
            foreach ((new NodeFinder())->findInstanceOf($current->stmts ?? [], Expr\MethodCall::class) as $call) {
                if (!$call->var instanceof Expr\Variable || 'this' !== $call->var->name || !$call->name instanceof Node\Identifier) {
                    continue;
                }
                $next = $class->getMethod($call->name->name);
                if (null !== $next && !isset($found[$next->name->toLowerString()])) {
                    $found[$next->name->toLowerString()] = $pending[] = $next;
                }
            }
        }

        return array_values($found);
    }

    /**
     * @param list<string> $names
     */
    private static function callsAny(Stmt\ClassMethod $method, array $names): bool
    {
        return null !== (new NodeFinder())->findFirst($method->stmts ?? [], static fn(Node $node): bool => ($node instanceof Expr\MethodCall
            || $node instanceof Expr\NullsafeMethodCall || $node instanceof Expr\StaticCall) && $node->name instanceof Node\Identifier && in_array($node->name->toLowerString(), $names, true));
    }

    private static function isOnlyPost(Node\Attribute $attribute, Scope $scope): bool
    {
        $methods = (new NodeFinder())->find($attribute->args, static fn(Node $node): bool => $node instanceof Node\Scalar\String_ && in_array(strtoupper($node->value), ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE'], true));
        $names = array_map(static fn(Node $node): string => $node instanceof Node\Scalar\String_ ? strtoupper($node->value) : '', $methods);

        return [] !== $names && !in_array('GET', $names, true);
    }
}
