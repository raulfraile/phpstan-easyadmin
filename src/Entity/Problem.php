<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Entity;

/**
 * A part of a path, such as "name" in "author.name", that its class does not have.
 */
final class Problem
{
    /**
     * @param list<string> $candidates names that would be valid
     */
    public function __construct(public readonly string $class, public readonly string $name, public readonly array $candidates, public readonly bool $exists = false, public readonly bool $isAssociation = false) {}
}
