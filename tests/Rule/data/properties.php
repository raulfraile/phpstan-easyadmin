<?php

namespace Example\Properties;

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

final class PropertiesController extends PostController
{
    public function configureCrud(Crud $crud): Crud
    {
        $crud->setSearchFields(null);

        return $crud
            ->setDefaultSort(['createdAt' => 'DESC', 'author.name' => 'ASC', 'author' => 'ASC'])
            ->setDefaultSort([
                'createdat' => 'DESC', // error: unknownProperty
                'summary' => 'ASC', // error: unknownProperty
            ])
            ->setSearchFields(['title', 'hidden', 'author.name', 'author.address.city'])
            ->setSearchFields([
                'titel', // error: unknownProperty
                'author', // error: unknownProperty
                'author.surname', // error: unknownProperty
            ]);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('title')
            ->add('author')
            ->add('titel') // error: unknownProperty
            ->add(TextFilter::new('hidden'))
            ->add(TextFilter::new('hiden')) // error: unknownProperty
            ->add(TextFilter::new('other')->setFormTypeOption('mapped', false));
    }
}

final class ParentController extends PostController
{
    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)->setDefaultSort(['titel' => 'ASC']); // error: unknownProperty
    }
}
