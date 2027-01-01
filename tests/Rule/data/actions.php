<?php

namespace Example\Actions;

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

final class ActionsController extends PostController
{
    public function configureActions(Actions $actions): Actions
    {
        $approve = Action::new('approve')->linkToCrudAction('approveAll');
        $missing = Action::new('missing')->linkToCrudAction('mising'); // error: unknownAction
        $private = Action::new('private')->linkToCrudAction('hidden'); // error: unknownAction
        $route = Action::new('route')->linkToCrudAction('withoutRoute'); // error: missingRoute
        $detail = Action::new('see')->linkToCrudAction(Action::DETAIL);
        $this->addAction('translate');

        return $actions
            ->add(Crud::PAGE_INDEX, $approve)
            ->setPermission('approve', 'ROLE_ADMIN')
            ->setPermission('aprove', 'ROLE_ADMIN') // error: unknownAction
            ->setPermission('approveAll', 'ROLE_ADMIN') // error: unknownAction
            ->setPermission('translate', 'ROLE_ADMIN')
            ->setPermission(Action::DELETE, 'ROLE_ADMIN')
            ->setPermissions([
                Action::NEW => 'ROLE_ADMIN',
                'nwe' => 'ROLE_ADMIN', // error: unknownAction
            ])
            ->disable(Action::EDIT, 'batchDelete')
            ->disable('remove') // error: unknownAction
            ->remove(Crud::PAGE_INDEX, 'deleet') // error: unknownAction
            ->update(Crud::PAGE_INDEX, 'edti', static fn(Action $action) => $action); // error: unknownAction
    }

    #[AdminRoute]
    public function approveAll(): Response
    {
        return new Response();
    }

    public function withoutRoute(): Response
    {
        return new Response();
    }

    private function hidden(): void {}

    private function addAction(string $name): void {}
}
