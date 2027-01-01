<?php

namespace Example\Sensitive;

use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use Example\Entity\Animal;
use Example\Entity\Magic;
use Example\Entity\Post;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

abstract class PostController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Post::class;
    }
}

final class SensitiveController extends PostController
{
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('password'); // error: sensitiveField
        yield TextField::new('apiKey')->hideOnIndex(); // error: sensitiveField
        yield TextField::new('resetToken'); // error: sensitiveField
        yield TextField::new('accessKey');
        yield TextField::new('password')->onlyOnForms();
        yield TextField::new('password')->setPermission('ROLE_BOSS');
        yield TextField::new('apiKey')->formatValue(static fn() => '***');
        yield TextField::new('password')->hideOnIndex()->hideOnDetail();
    }
}

final class ByPageController extends PostController
{
    public function configureFields(string $pageName): iterable
    {
        if (Crud::PAGE_EDIT === $pageName) {
            yield TextField::new('password');
        }
    }
}
