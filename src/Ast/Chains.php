<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Ast;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

/**
 * Finds the objects made with new() in a class, and everything that is called on them.
 */
final class Chains
{
    /** Methods that keep an object as it is */
    private const KEEPERS = ['add', 'set', 'addbatchaction', 'addaction', 'addentryaction'];

    /**
     * @return list<Chain>
     */
    public static function in(Stmt\ClassLike $class): array
    {
        $chains = [];
        foreach ($class->getMethods() as $method) {
            array_push($chains, ...self::inMethod($method));
        }

        return $chains;
    }

    /**
     * @return list<Chain>
     */
    private static function inMethod(Stmt\ClassMethod $method): array
    {
        $visitor = new class extends NodeVisitorAbstract {
            /** @var list<Node> */
            private array $parents = [];
            /** @var list<array{Chain, ?string}> */
            public array $chains = [];
            /** @var array<string, list<Expr\MethodCall>> calls that start in each variable */
            public array $calls = [];
            /** @var array<string, int> */
            public array $assignments = [];
            /** @var array<string, true> variables given to other code */
            public array $shared = [];

            public function enterNode(Node $node)
            {
                if ($node instanceof Expr\Assign && $node->var instanceof Expr\Variable && is_string($node->var->name)) {
                    $this->assignments[$node->var->name] = ($this->assignments[$node->var->name] ?? 0) + 1;
                }
                if ($node instanceof Expr\Variable && is_string($node->name)) {
                    [$calls, $top] = $this->wrapping($node);
                    foreach ($calls as $call) {
                        $this->calls[$node->name][] = $call;
                    }
                    if ($this->isGiven($top)) {
                        $this->shared[$node->name] = true;
                    }
                }
                if ($node instanceof Expr\StaticCall && $node->class instanceof Node\Name && $node->name instanceof Node\Identifier && !$node->isFirstClassCallable()) {
                    [$calls, $top] = $this->wrapping($node);
                    $chain = new Chain($node->class, $node, $node->name->toLowerString());
                    $chain->calls = $calls;
                    $chain->isShared = $this->isGiven($top);
                    $chain->isConditional = $this->isConditional();
                    $parent = $this->parents[$top - 1] ?? null;
                    $variable = $parent instanceof Expr\Assign && $parent->var instanceof Expr\Variable && is_string($parent->var->name) ? $parent->var->name : null;
                    if (null === $variable && $parent instanceof Expr\Assign) {
                        $chain->isShared = true;
                    }
                    $this->chains[] = [$chain, $variable];
                }
                $this->parents[] = $node;

                return null;
            }

            public function leaveNode(Node $node)
            {
                array_pop($this->parents);

                return null;
            }

            /**
             * @return array{list<Expr\MethodCall>, int} the calls on the node, and the position of the last one
             */
            private function wrapping(Node $node): array
            {
                $calls = [];
                $top = count($this->parents);
                while ($top > 0) {
                    $parent = $this->parents[$top - 1];
                    if (!$parent instanceof Expr\MethodCall || $parent->var !== $node) {
                        break;
                    }
                    $calls[] = $node = $parent;
                    --$top;
                }

                return [$calls, $top];
            }

            /**
             * Whether the expression is an argument of other code, that may change it.
             */
            private function isGiven(int $top): bool
            {
                if (!($this->parents[$top - 1] ?? null) instanceof Node\Arg) {
                    return false;
                }
                $call = $this->parents[$top - 2] ?? null;

                return !($call instanceof Expr\MethodCall && $call->name instanceof Node\Identifier && in_array($call->name->toLowerString(), Chains::keepers(), true));
            }

            private function isConditional(): bool
            {
                foreach ($this->parents as $parent) {
                    if ($parent instanceof Stmt\If_ || $parent instanceof Expr\Ternary || $parent instanceof Expr\Match_ || $parent instanceof Stmt\Switch_ || $parent instanceof Expr\BinaryOp) {
                        return true;
                    }
                }

                return false;
            }
        };
        $traverser = new NodeTraverser($visitor);
        $traverser->traverse([$method]);

        $chains = [];
        foreach ($visitor->chains as [$chain, $variable]) {
            if (null !== $variable) {
                array_push($chain->calls, ...$visitor->calls[$variable] ?? []);
                $chain->isShared = $chain->isShared || $visitor->assignments[$variable] > 1 || isset($visitor->shared[$variable]);
            }
            $chains[] = $chain;
        }

        return $chains;
    }

    /**
     * @internal
     *
     * @return list<string>
     */
    public static function keepers(): array
    {
        return self::KEEPERS;
    }
}
