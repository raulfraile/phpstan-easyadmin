<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Crud;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PHPStan\Parser\Parser;
use PHPStan\Parser\ParserErrorsException;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * The entity of each CRUD controller, that is the class that getEntityFqcn() returns.
 */
final class Entities
{
    /** @var array<string, ClassReflection|null> by controller */
    private array $entities = [];

    public function __construct(private ReflectionProvider $reflectionProvider, private Parser $parser) {}

    public function of(ClassReflection $controller): ?ClassReflection
    {
        if (!array_key_exists($controller->getName(), $this->entities)) {
            $this->entities[$controller->getName()] = $this->find($controller);
        }

        return $this->entities[$controller->getName()];
    }

    private function find(ClassReflection $controller): ?ClassReflection
    {
        if (!$controller->implementsInterface(EasyAdmin::CONTROLLER) || !$controller->hasNativeMethod('getEntityFqcn')) {
            return null;
        }
        $method = $controller->getNativeReflection()->getMethod('getEntityFqcn');
        $file = $method->getFileName();
        if (false === $file || $method->isAbstract()) {
            return null;
        }
        try {
            $nodes = $this->parser->parseFile($file);
        } catch (ParserErrorsException) {
            return null;
        }

        $finder = new NodeFinder();
        $line = $method->getStartLine();
        $node = $finder->findFirst($nodes, static fn(Node $node): bool => $node instanceof Stmt\ClassMethod && 'getentityfqcn' === $node->name->toLowerString()
            && $node->getStartLine() <= $line && $line <= $node->getEndLine());
        if (!$node instanceof Stmt\ClassMethod) {
            return null;
        }
        $returns = $finder->findInstanceOf($node->stmts ?? [], Stmt\Return_::class);
        $value = 1 === count($returns) ? $returns[0]->expr : null;
        $class = $value instanceof Expr\ClassConstFetch && $value->class instanceof Node\Name && !$value->class->isSpecialClassName()
            && $value->name instanceof Node\Identifier && 'class' === $value->name->toLowerString() ? $value->class->toString() : null;

        return null !== $class && $this->reflectionProvider->hasClass($class) ? $this->reflectionProvider->getClass($class) : null;
    }
}
