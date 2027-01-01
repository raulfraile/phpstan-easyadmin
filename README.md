<p align="center">
  <img src="doc/images/logo.svg" width="128" height="128" alt="">
</p>

<h1 align="center">PHPStan extension for EasyAdmin</h1>

A [PHPStan](https://phpstan.org) extension that finds mistakes in [EasyAdmin](https://github.com/EasyCorp/EasyAdminBundle)
backends that PHP accepts: fields and actions that do not exist, and actions that look protected and are not.

```php
final class PostCrudController extends AbstractCrudController
{
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('titel');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::new('approve')->linkToCrudAction('approve'))
            ->setPermission('aprove', 'ROLE_EDITOR');
    }
}
```

```
 5    The field "titel" cannot be read: App\Entity\Post does not have "titel", nor a public method to get it.
      🪪  easyadmin.unknownField
      💡  EasyAdmin shows it as "Inaccessible", and forms with it fail. Did you mean "title"?
 12   setPermission() is for the action "aprove", that does not exist.
      🪪  easyadmin.unknownAction
      💡  EasyAdmin ignores it without any error, so it protects nothing. Did you mean "approve"?
```

EasyAdmin is configured with text, so these mistakes only show when somebody opens the page. Some never give an error.

> [!NOTE]
> This is a new project, and it is not an official package of EasyAdmin.

## Installation

```bash
composer require --dev raulfraile/phpstan-easyadmin phpstan/extension-installer
```

Without `phpstan/extension-installer`, include the extension in `phpstan.neon`:

```neon
includes:
    - vendor/raulfraile/phpstan-easyadmin/extension.neon
```

It needs PHP 8.1 and PHPStan 2.1 or later, and supports EasyAdmin 4 and 5. It does not start the application or use the
database.

## What it finds

### Names that do not exist

| Identifier | Finds |
|---|---|
| `easyadmin.unknownField` | Fields that the entity does not have and cannot be read, also with dots, such as `author.name` |
| `easyadmin.unknownProperty` | Properties in `setDefaultSort()`, `setSearchFields()` and the filters that Doctrine does not store |
| `easyadmin.unknownAction` | `setPermission()`, `disable()`, `update()`, `remove()` and `reorder()` with an action that does not exist, and `linkToCrudAction()` with a method that does not exist or is not public |
| `easyadmin.missingRoute` | In EasyAdmin 5, `linkToCrudAction()` with a method without `#[AdminRoute]` |

### Access

| Identifier | Finds |
|---|---|
| `easyadmin.hiddenOnly` | `setPermission()` and `disable()` on an action when they only hide its button, and whoever knows the URL can still open it |
| `easyadmin.changesWithLink` | Custom actions that call `flush()` and are a plain link, so another website can run them in the browser of an administrator ([CSRF](https://owasp.org/www-community/attacks/csrf)) |
| `easyadmin.sensitiveField` | Passwords, tokens and keys that the list or the detail page show |

**When does a permission only hide the button?** With `linkToRoute()` and `linkToUrl()` to a route of another controller,
in all the versions. With `linkToCrudAction()`, before EasyAdmin 4.29.17 and 5.10.0. The extension looks for
`#[IsGranted]`, `denyAccessUnlessGranted()` or a similar check in the destination, and reports the action if there is none.

## Configuration

These are the values by default:

```neon
parameters:
    easyadmin:
        # Version of EasyAdmin, such as 5.10.0. By default, the installed one
        version: null
        # Routes that access_control protects in security.yaml, such as app_report_*
        protectedRoutes: []
        rules:
            unknownField: true
            unknownProperty: true
            unknownAction: true
            missingRoute: true
            hiddenOnly: true
            changesWithLink: true
            sensitiveField: true
```

To accept one error, use `@phpstan-ignore easyadmin.sensitiveField` with the reason in parentheses.

## What it does not find

When a name is not known for sure, nothing is reported. An analysis without errors does not mean that the backend is
safe.

- **Names that are only known when the code runs**, such as the ones in a loop. If the project creates an action with such a
  name, `easyadmin.unknownAction` does not check the names of the other actions either
- **Entities with subclasses or `__get()`**, as the property may be there
- **Doctrine mapping in XML or PHP files**: `easyadmin.unknownProperty` only reads attributes
- **Custom fields and filters**, as they may not need the property
- **Rules in `access_control`**, in `security.yaml`: add their routes to `protectedRoutes`
- **Data saved by another class**: `easyadmin.changesWithLink` only follows the methods of the same controller
- **Twig templates**

## Contributing

See [CONTRIBUTING](CONTRIBUTING.md). To report a security problem, see [SECURITY](SECURITY.md).

## License

[MIT](LICENSE)
