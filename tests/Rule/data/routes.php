<?php

namespace Example\Routes;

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

final class RoutesController extends PostController
{
    public function configureActions(Actions $actions): Actions
    {
        $report = Action::new('report')->linkToRoute('app_admin_report');

        return $actions
            ->add(Crud::PAGE_INDEX, $report)
            ->add(Crud::PAGE_INDEX, Action::new('url')->linkToUrl(fn() => $this->generateUrl('app_admin_report')))
            ->add(Crud::PAGE_INDEX, Action::new('guarded')->linkToRoute('app_admin_guarded'))
            ->add(Crud::PAGE_INDEX, Action::new('firewall')->linkToRoute('app_admin_firewall_x'))
            ->add(Crud::PAGE_INDEX, Action::new('public')->linkToRoute('app_post'))
            ->add(Crud::PAGE_INDEX, Action::new('unknown')->linkToRoute('other'))
            ->add(Crud::PAGE_INDEX, Action::new('open')->linkToRoute('app_admin_report'))
            ->setPermission('report', 'ROLE_BOSS') // error: hiddenOnly
            ->disable('url') // error: hiddenOnly
            ->setPermission('guarded', 'ROLE_BOSS')
            ->setPermission('firewall', 'ROLE_BOSS')
            ->setPermission('public', 'ROLE_BOSS')
            ->setPermission('unknown', 'ROLE_BOSS');
    }
}

#[Route('/x', name: 'app_')]
final class ReportController
{
    #[Route('/report', name: 'admin_report')]
    public function report(): Response
    {
        return new Response();
    }

    #[IsGranted('ROLE_BOSS')]
    #[Route('/guarded', name: 'admin_guarded')]
    public function guarded(): Response
    {
        return new Response();
    }

    #[Route('/firewall', name: 'admin_firewall_x')]
    public function firewall(): Response
    {
        return new Response();
    }

    #[Route('/post', name: 'post')]
    public function post(): Response
    {
        return new Response();
    }
}
