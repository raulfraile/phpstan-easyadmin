<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Ast;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;

/**
 * An object and the methods called on it, as in TextField::new('title')->hideOnIndex(), also when it is kept in a variable.
 */
final class Chain
{
    /** @var list<Expr\MethodCall> */
    public array $calls = [];
    /** Whether other code may change it */
    public bool $isShared = false;
    /** Whether it only exists in some cases */
    public bool $isConditional = false;

    public function __construct(public readonly Name $class, public readonly Expr\StaticCall $start, public readonly string $method) {}

    public function has(string ...$methods): bool
    {
        foreach ($methods as $method) {
            if (null !== $this->call($method)) {
                return true;
            }
        }

        return false;
    }

    public function call(string $method): ?Expr\MethodCall
    {
        foreach ($this->calls as $call) {
            if ($call->name instanceof Identifier && $call->name->toLowerString() === strtolower($method)) {
                return $call;
            }
        }

        return null;
    }

    public static function argument(Expr\MethodCall|Expr\StaticCall $call, int $position, string $name): ?Expr
    {
        foreach ($call->getRawArgs() as $index => $argument) {
            if (!$argument instanceof Arg || $argument->unpack) {
                return null;
            }
            if (null !== $argument->name ? $argument->name->name === $name : $index === $position) {
                return $argument->value;
            }
        }

        return null;
    }
}
