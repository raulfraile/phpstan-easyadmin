<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Entity;

use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Properties of the entities, with the rules of the PropertyAccess component of Symfony and the mapping of Doctrine.
 *
 * Everything returns null when there is no problem, or when it cannot be known.
 */
final class Properties
{
    private const GETTERS = ['get', 'is', 'has', 'can'];
    private const MAPPING = 'Doctrine\ORM\Mapping\\';
    private const ASSOCIATIONS = ['OneToOne', 'OneToMany', 'ManyToOne', 'ManyToMany', 'Embedded'];

    public function __construct(private ReflectionProvider $reflectionProvider) {}

    public function unreadable(ClassReflection $entity, string $path): ?Problem
    {
        $class = $entity;
        foreach ($this->parts($path) as $name) {
            if (null === $class) {
                return null;
            }
            $type = $this->readableType($class, $name);
            if (null === $type) {
                if (self::mayBeInSubclass($class)) {
                    return null;
                }

                return new Problem($class->getDisplayName(), $name, $this->readable($class));
            }
            $class = self::classOf($type);
        }

        return null;
    }

    /**
     * Like unreadable(), for what ends in a query.
     *
     * @param bool $needsField whether an association is not enough, as in a search
     */
    public function unmapped(ClassReflection $entity, string $path, bool $needsField = false): ?Problem
    {
        $class = $entity;
        $parts = $this->parts($path);
        foreach ($parts as $position => $name) {
            if (null === $class || !$this->isMappedWithAttributes($class)) {
                return null;
            }
            $property = self::property($class, $name);
            $attribute = null !== $property ? self::mapping($property) : null;
            if (null === $property || null === $attribute) {
                if (self::mayBeInSubclass($class)) {
                    return null;
                }

                return new Problem($class->getDisplayName(), $name, $this->mapped($class), null !== $property);
            }
            if ($needsField && count($parts) - 1 === $position && self::isAssociation($attribute)) {
                return new Problem($class->getDisplayName(), $name, [], true, true);
            }
            $class = $this->target($property, $attribute);
        }

        return null;
    }

    /**
     * Whether the entities of the class are of its subclasses, that may have more properties.
     */
    private static function mayBeInSubclass(ClassReflection $class): bool
    {
        foreach ($class->getNativeReflection()->getAttributes() as $attribute) {
            if (self::MAPPING.'InheritanceType' === $attribute->getName()) {
                return true;
            }
        }

        return $class->isAbstract() || $class->isInterface();
    }

    /**
     * @param \ReflectionAttribute<object> $attribute
     */
    private static function isAssociation(\ReflectionAttribute $attribute): bool
    {
        return in_array(substr($attribute->getName(), strlen(self::MAPPING)), self::ASSOCIATIONS, true);
    }

    /**
     * @return list<string>
     */
    private function parts(string $path): array
    {
        return 1 === preg_match('/^\w+(\.\w+)*$/', $path) ? explode('.', $path) : [];
    }

    private function readableType(ClassReflection $class, string $name): ?Type
    {
        $camel = str_replace(' ', '', ucwords(str_replace('_', ' ', $name)));
        foreach ([...array_map(static fn(string $prefix): string => $prefix.$camel, self::GETTERS), lcfirst($camel)] as $method) {
            if ($class->hasNativeMethod($method) && $class->getNativeMethod($method)->isPublic()) {
                return $class->getNativeMethod($method)->getVariants()[0]->getReturnType();
            }
        }
        if ($class->hasNativeProperty($name) && $class->getNativeProperty($name)->isPublic()) {
            return $class->getNativeProperty($name)->getReadableType();
        }

        return $class->hasNativeMethod('__get') || $class->implementsInterface(\ArrayAccess::class) ? new MixedType() : null;
    }

    private static function classOf(Type $type): ?ClassReflection
    {
        $classes = TypeCombinator::removeNull($type)->getObjectClassReflections();

        return 1 === count($classes) ? $classes[0] : null;
    }

    /**
     * @return list<string>
     */
    private function readable(ClassReflection $class): array
    {
        $names = [];
        foreach ($class->getNativeReflection()->getMethods() as $method) {
            if ($method->isPublic() && !$method->isStatic() && 1 === preg_match('/^(?:get|is|has|can)([A-Z]\w*)$/', $method->getName(), $match)) {
                $names[] = lcfirst($match[1]);
            }
        }
        foreach ($class->getNativeReflection()->getProperties() as $property) {
            if ($property->isPublic()) {
                $names[] = $property->getName();
            }
        }

        return $names;
    }

    private function isMappedWithAttributes(ClassReflection $class): bool
    {
        foreach ($class->getNativeReflection()->getAttributes() as $attribute) {
            if (in_array($attribute->getName(), [self::MAPPING.'Entity', self::MAPPING.'Embeddable', self::MAPPING.'MappedSuperclass'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The property of the class or of any of its parents, that may have it as private.
     */
    private static function property(ClassReflection $class, string $name): ?\ReflectionProperty
    {
        foreach ([$class, ...$class->getParents()] as $current) {
            if ($current->getNativeReflection()->hasProperty($name)) {
                return $current->getNativeReflection()->getProperty($name);
            }
        }

        return null;
    }

    /**
     * @return \ReflectionAttribute<object>|null
     */
    private static function mapping(\ReflectionProperty $property): ?\ReflectionAttribute
    {
        foreach ($property->getAttributes() as $attribute) {
            if (str_starts_with($attribute->getName(), self::MAPPING)) {
                $found = $attribute;
                if (self::isAssociation($attribute)) {
                    return $attribute;
                }
            }
        }

        return $found ?? null;
    }

    /**
     * @return list<string>
     */
    private function mapped(ClassReflection $class): array
    {
        $names = [];
        foreach ([$class, ...$class->getParents()] as $current) {
            foreach ($current->getNativeReflection()->getProperties() as $property) {
                if (null !== self::mapping($property)) {
                    $names[] = $property->getName();
                }
            }
        }

        return $names;
    }

    /**
     * @param \ReflectionAttribute<object> $attribute
     */
    private function target(\ReflectionProperty $property, \ReflectionAttribute $attribute): ?ClassReflection
    {
        if (!self::isAssociation($attribute)) {
            return null;
        }
        foreach ($attribute->getArguments() as $key => $argument) {
            if (in_array($key, [0, 'targetEntity', 'class'], true) && is_string($argument) && $this->reflectionProvider->hasClass($argument)) {
                return $this->reflectionProvider->getClass($argument);
            }
        }
        $type = $property->getType();
        $target = $type instanceof \ReflectionNamedType && !$type->isBuiltin() ? $type->getName() : null;

        return null !== $target && $this->reflectionProvider->hasClass($target) && !$this->reflectionProvider->getClass($target)->isInterface() ? $this->reflectionProvider->getClass($target) : null;
    }
}
