<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Tests\Rule;

use PHPUnit\Framework\Attributes\DataProvider;

final class OldVersionTest extends ExampleTestCase
{
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__.'/../../extension.neon', __DIR__.'/data/old.neon'];
    }

    #[DataProvider('examples')]
    public function testExample(string $name): void
    {
        $this->assertExample($name);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function examples(): iterable
    {
        foreach (['hidden'] as $name) {
            yield $name => [$name];
        }
    }
}
