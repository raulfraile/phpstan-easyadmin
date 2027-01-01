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
use PHPStanEasyAdmin\Ast\Chain;
use PHPStanEasyAdmin\Ast\Chains;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\EasyAdmin;

/**
 * Passwords, tokens and keys that the list or the detail page show to everybody in the backend.
 */
final class SensitiveFieldRule extends ControllerRule
{
    private const NAME = '/^(?!plain_).*(?<![a-z])(?:password|passwd|password_hash|secret|token|api_?key|private_key|secret_key|access_key_secret|secret_access_key)$/';
    private const TEXT = ['TextField', 'TextareaField', 'Field', 'CodeEditorField', 'TextEditorField', 'HiddenField'];

    public function __construct(private ReflectionProvider $reflectionProvider) {}

    protected function check(Stmt\ClassLike $node, ClassReflection $class, Scope $scope): array
    {
        $errors = [];
        foreach (Chains::in($node) as $chain) {
            $field = $scope->resolveName($chain->class);
            if ('new' !== $chain->method || $chain->isShared || $chain->isConditional || !EasyAdmin::owns($field) || !in_array($chain->class->getLast(), self::TEXT, true)
                || !$this->reflectionProvider->hasClass($field) || !self::isVisible($chain) || $chain->has('setPermission', 'formatValue', 'setTemplatePath', 'setValue')) {
                continue;
            }
            $name = Text::of(Chain::argument($chain->start, 0, 'propertyName'), $scope);
            if (null === $name || 1 !== preg_match(self::NAME, strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '_', $name))) || self::dependsOnPage($node, $chain)) {
                continue;
            }
            $errors[] = self::error(
                'sensitiveField',
                $chain->start->getStartLine(),
                sprintf('The field "%s" is shown to everybody who can open the list or the detail page.', $name),
                'Call onlyOnForms() or setPermission(), or remove the field.',
                'security.html',
            );
        }

        return $errors;
    }

    private static function isVisible(Chain $chain): bool
    {
        return !$chain->has('onlyOnForms', 'onlyWhenCreating', 'onlyWhenUpdating') && !($chain->has('hideOnIndex') && $chain->has('hideOnDetail'));
    }

    /**
     * Whether the method decides with $pageName, so the field may only be in the forms.
     */
    private static function dependsOnPage(Stmt\ClassLike $class, Chain $chain): bool
    {
        foreach ($class->getMethods() as $method) {
            if ($method->getStartFilePos() <= $chain->start->getStartFilePos() && $chain->start->getEndFilePos() <= $method->getEndFilePos()) {
                return 'configurefields' !== $method->name->toLowerString()
                    || null !== (new NodeFinder())->findFirst($method->stmts ?? [], static fn(Node $node): bool => $node instanceof Expr\Variable && 'pageName' === $node->name);
            }
        }

        return true;
    }
}
