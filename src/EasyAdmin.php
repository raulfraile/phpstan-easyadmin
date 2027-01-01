<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin;

use PHPStan\Reflection\ReflectionProvider;

/**
 * Names and version of EasyAdmin.
 */
final class EasyAdmin
{
    public const ACTION = 'EasyCorp\Bundle\EasyAdminBundle\Config\Action';
    public const ACTION_GROUP = 'EasyCorp\Bundle\EasyAdminBundle\Config\ActionGroup';
    public const ACTIONS = 'EasyCorp\Bundle\EasyAdminBundle\Config\Actions';
    public const CRUD = 'EasyCorp\Bundle\EasyAdminBundle\Config\Crud';
    public const FILTERS = 'EasyCorp\Bundle\EasyAdminBundle\Config\Filters';
    public const CONTROLLER = 'EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\CrudControllerInterface';
    public const FIELD = 'EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface';
    public const FILTER = 'EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterInterface';
    public const FORM_FIELD = 'EasyCorp\Bundle\EasyAdminBundle\Field\FormField';
    public const ADMIN_ROUTE = 'EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute';

    /** Actions that exist without declaring them */
    public const BUILT_IN_ACTIONS = [
        'batchDelete', 'delete', 'detail', 'edit', 'index', 'new', 'saveAndAddAnother', 'saveAndContinue', 'saveAndReturn',
        'autocomplete', 'renderFilters',
    ];

    public function __construct(private ReflectionProvider $reflectionProvider, private ?string $version) {}

    /**
     * Whether the class is from the bundle itself, and so its behavior is known.
     */
    public static function owns(string $class): bool
    {
        return str_starts_with($class, 'EasyCorp\Bundle\EasyAdminBundle\\');
    }

    /**
     * Since 4.29.17 and 5.10.0, the permission of an action is checked when its URL is requested, and not only to show its button.
     */
    public function checksCustomActions(): bool
    {
        $version = $this->version();

        return null === $version || version_compare($version, '5.10.0', '>=') || (version_compare($version, '4.29.17', '>=') && version_compare($version, '5.0.0', '<'));
    }

    /**
     * Since version 5, a custom action without #[AdminRoute] does not work.
     */
    public function needsAdminRoute(): bool
    {
        $version = $this->version();

        return null !== $version && version_compare($version, '5.0.0', '>=');
    }

    private function version(): ?string
    {
        return $this->version ??= $this->installedVersion();
    }

    private function installedVersion(): ?string
    {
        if (!$this->reflectionProvider->hasClass(self::ACTION)) {
            return null;
        }
        $file = $this->reflectionProvider->getClass(self::ACTION)->getFileName();
        $installed = null === $file ? '' : dirname($file, 5).'/composer/installed.json';
        if (!is_file($installed)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($installed), true);
        $packages = is_array($data) ? $data['packages'] ?? [] : [];
        foreach (is_array($packages) ? $packages : [] as $package) {
            if (is_array($package) && 'easycorp/easyadmin-bundle' === ($package['name'] ?? null) && is_string($package['version'] ?? null)) {
                $version = ltrim($package['version'], 'v');

                return 1 === preg_match('/^\d/', $version) ? $version : null;
            }
        }

        return null;
    }
}
