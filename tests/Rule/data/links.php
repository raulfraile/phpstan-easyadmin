<?php

namespace Example\Links;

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

final class LinksController extends PostController
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::new('approve')->linkToCrudAction('approve')) // error: changesWithLink
            ->add(Crud::PAGE_INDEX, Action::new('indirect')->linkToCrudAction('indirect')) // error: changesWithLink
            ->add(Crud::PAGE_INDEX, Action::new('asForm')->linkToCrudAction('approve')->renderAsForm())
            ->add(Crud::PAGE_INDEX, Action::new('onlyPost')->linkToCrudAction('onlyPost'))
            ->add(Crud::PAGE_INDEX, Action::new('withToken')->linkToCrudAction('withToken'))
            ->add(Crud::PAGE_INDEX, Action::new('export')->linkToCrudAction('export'))
            ->addBatchAction(Action::new('batch')->linkToCrudAction('batch'));
    }

    #[AdminRoute]
    public function approve(): Response
    {
        $this->entityManager->flush();

        return new Response();
    }

    #[AdminRoute]
    public function indirect(): Response
    {
        return $this->save();
    }

    #[AdminRoute(options: ['methods' => ['POST']])]
    public function onlyPost(): Response
    {
        return $this->save();
    }

    #[AdminRoute]
    public function withToken(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('x', (string) $request->request->get('token'))) {
            throw $this->createAccessDeniedException();
        }

        return $this->save();
    }

    #[AdminRoute]
    public function export(): Response
    {
        return new Response();
    }

    #[AdminRoute]
    public function batch(BatchActionDto $batch): Response
    {
        return $this->save();
    }

    private function save(): Response
    {
        $this->entityManager->flush();

        return new Response();
    }
}
