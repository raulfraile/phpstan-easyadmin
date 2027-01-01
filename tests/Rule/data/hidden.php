<?php

namespace Example\Hidden;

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

final class HiddenController extends PostController
{
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::new('approve')->linkToCrudAction('approve'))
            ->add(Crud::PAGE_INDEX, Action::new('guarded')->linkToCrudAction('guarded'))
            ->add(Crud::PAGE_INDEX, Action::new('inside')->linkToCrudAction('inside'))
            ->setPermission('approve', 'ROLE_BOSS') // error: hiddenOnly
            ->setPermission('guarded', 'ROLE_BOSS')
            ->setPermission('inside', 'ROLE_BOSS')
            ->setPermission(Action::DELETE, 'ROLE_BOSS');
    }

    public function approve(): Response
    {
        return new Response();
    }

    #[IsGranted('ROLE_BOSS')]
    public function guarded(): Response
    {
        return new Response();
    }

    public function inside(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_BOSS');

        return new Response();
    }
}
