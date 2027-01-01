<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Rule;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\Collector\ActionNameCollector;
use PHPStanEasyAdmin\Collector\ActionUseCollector;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * Names of actions that no action has. With setPermission() and disable() nothing fails, so the action stays open.
 *
 * @implements Rule<CollectedDataNode>
 */
final class UnknownActionRule implements Rule
{
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        // Without the rest of the files, some actions are missing
        if ($node->isOnlyFilesAnalysis()) {
            return [];
        }

        $names = array_merge(EasyAdmin::BUILT_IN_ACTIONS, ...array_values($node->get(ActionNameCollector::class)));
        if (in_array('', $names, true)) {
            return [];
        }

        $errors = [];
        foreach ($node->get(ActionUseCollector::class) as $file => $calls) {
            foreach (array_merge(...$calls) as [$method, $name, $line]) {
                if (in_array($name, $names, true)) {
                    continue;
                }
                $isSilent = in_array(strtolower($method), ['setpermission', 'setpermissions', 'disable'], true);
                $errors[] = RuleErrorBuilder::message(sprintf('%s() is for the action "%s", that does not exist.', $method, $name))
                    ->identifier('easyadmin.unknownAction')
                    ->file($file)
                    ->line($line)
                    ->tip(($isSilent ? 'EasyAdmin ignores it without any error, so it protects nothing.' : 'EasyAdmin fails when the page is opened.')
                        .Text::suggestion($name, $names).' See https://symfony.com/bundles/EasyAdminBundle/current/actions.html')
                    ->build();
            }
        }

        return $errors;
    }
}
