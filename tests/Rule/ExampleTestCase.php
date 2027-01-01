<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Tests\Rule;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\DirectRegistry;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPStanEasyAdmin\Collector\ActionNameCollector;
use PHPStanEasyAdmin\Collector\ActionUseCollector;
use PHPStanEasyAdmin\Collector\RestrictedLinkCollector;
use PHPStanEasyAdmin\Collector\RouteCollector;
use PHPStanEasyAdmin\Rule\ChangesWithLinkRule;
use PHPStanEasyAdmin\Rule\HiddenActionRule;
use PHPStanEasyAdmin\Rule\HiddenRouteRule;
use PHPStanEasyAdmin\Rule\LinkedMethodRule;
use PHPStanEasyAdmin\Rule\SensitiveFieldRule;
use PHPStanEasyAdmin\Rule\UnknownActionRule;
use PHPStanEasyAdmin\Rule\UnknownFieldRule;
use PHPStanEasyAdmin\Rule\UnknownPropertyRule;

/**
 * Each line of the examples with a comment such as "// error: unknownField" must give that error, and no other line
 * may give any. All the rules run with every example.
 *
 * @extends RuleTestCase<Rule>
 */
abstract class ExampleTestCase extends RuleTestCase
{
    private const RULES = [
        UnknownFieldRule::class, UnknownPropertyRule::class, UnknownActionRule::class, LinkedMethodRule::class,
        HiddenActionRule::class, HiddenRouteRule::class, ChangesWithLinkRule::class, SensitiveFieldRule::class,
    ];

    /**
     * @return Rule<Node>
     */
    protected function getRule(): Rule
    {
        $rules = new DirectRegistry(array_map(static fn(string $class): Rule => self::getContainer()->getByType($class), self::RULES));

        return new class ($rules) implements Rule {
            public function __construct(private DirectRegistry $rules) {}

            public function getNodeType(): string
            {
                return Node::class;
            }

            public function processNode(Node $node, Scope $scope): array
            {
                $errors = [];
                if ($node instanceof InClassNode || $node instanceof CollectedDataNode) {
                    foreach ($this->rules->getRules($node::class) as $rule) {
                        array_push($errors, ...$rule->processNode($node, $scope));
                    }
                }

                return $errors;
            }
        };
    }

    protected function getCollectors(): array
    {
        return array_map(static fn(string $class) => self::getContainer()->getByType($class), [
            ActionNameCollector::class, ActionUseCollector::class, RouteCollector::class, RestrictedLinkCollector::class,
        ]);
    }

    protected function assertExample(string $name): void
    {
        $file = __DIR__.'/data/'.$name.'.php';
        require_once __DIR__.'/data/entities.php';
        require_once $file;

        $expected = [];
        foreach (explode("\n", (string) file_get_contents($file)) as $index => $line) {
            if (1 === preg_match('~// error: (.+)$~', trim($line), $match)) {
                foreach (explode(', ', $match[1]) as $identifier) {
                    $expected[] = ($index + 1).': '.$identifier;
                }
            }
        }

        $actual = [];
        foreach ($this->gatherAnalyserErrors([$file]) as $error) {
            $identifier = (string) $error->getIdentifier();
            self::assertStringStartsWith('easyadmin.', $identifier, $error->getMessage());
            $actual[] = $error->getLine().': '.substr($identifier, strlen('easyadmin.'));
        }

        sort($expected);
        sort($actual);
        self::assertSame($expected, $actual);
    }
}
