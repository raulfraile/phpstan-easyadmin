<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Rule;

use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStanEasyAdmin\Ast\Chain;
use PHPStanEasyAdmin\Ast\Chains;
use PHPStanEasyAdmin\Ast\Text;
use PHPStanEasyAdmin\Crud\Entities;
use PHPStanEasyAdmin\EasyAdmin;
use PHPStanEasyAdmin\Entity\Properties;

/**
 * Fields that the entity does not have. EasyAdmin does not fail in the pages that show them: it writes "Inaccessible".
 */
final class UnknownFieldRule extends ControllerRule
{
    /** Methods that give the value or the template, so the property is not needed */
    private const OWN_VALUE = ['setValue', 'setVirtual', 'setTemplatePath', 'setProperty'];

    public function __construct(private ReflectionProvider $reflectionProvider, private Entities $entities, private Properties $properties) {}

    protected function check(Stmt\ClassLike $node, ClassReflection $class, Scope $scope): array
    {
        $entity = $this->entities->of($class);
        if (null === $entity) {
            return [];
        }

        $errors = [];
        foreach (Chains::in($node) as $chain) {
            $field = $scope->resolveName($chain->class);
            // A field of the project may have its own template
            if ('new' !== $chain->method || $chain->isShared || !EasyAdmin::owns($field) || EasyAdmin::FORM_FIELD === $field || !$this->isField($field)
                || $chain->has(...self::OWN_VALUE) || self::isUnmapped($chain, $scope)) {
                continue;
            }
            $name = Text::of(Chain::argument($chain->start, 0, 'propertyName'), $scope);
            $problem = null !== $name ? $this->properties->unreadable($entity, $name) : null;
            if (null !== $problem) {
                $errors[] = self::error(
                    'unknownField',
                    $chain->start->getStartLine(),
                    sprintf('The field "%s" cannot be read: %s does not have "%s", nor a public method to get it.', $name, $problem->class, $problem->name),
                    'EasyAdmin shows it as "Inaccessible", and forms with it fail.'.Text::suggestion($problem->name, $problem->candidates),
                    'fields.html',
                );
            }
        }

        return $errors;
    }

    private function isField(string $class): bool
    {
        return $this->reflectionProvider->hasClass($class) && $this->reflectionProvider->getClass($class)->implementsInterface(EasyAdmin::FIELD);
    }

    /**
     * Whether it is a field of the form that the entity does not need, such as a password to confirm.
     */
    private static function isUnmapped(Chain $chain, Scope $scope): bool
    {
        foreach ($chain->calls as $call) {
            if (!$call->name instanceof \PhpParser\Node\Identifier) {
                continue;
            }
            $name = $call->name->toLowerString();
            if (in_array($name, ['setformtypeoption', 'setformtypeoptionifnotset'], true) && 'mapped' === Text::of(Chain::argument($call, 0, 'optionName'), $scope)) {
                return true;
            }
            if ('setformtypeoptions' === $name) {
                $options = Chain::argument($call, 0, 'options');
                if (null === $options || !$scope->getType($options)->hasOffsetValueType(new \PHPStan\Type\Constant\ConstantStringType('mapped'))->no()) {
                    return true;
                }
            }
        }

        return false;
    }
}
