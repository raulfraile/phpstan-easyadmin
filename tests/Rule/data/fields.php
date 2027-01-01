<?php

namespace Example\Fields;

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

final class FieldsController extends PostController
{
    public function configureFields(string $pageName): iterable
    {
        yield FormField::addPanel('Any text');
        yield IdField::new('id');
        yield TextField::new('title');
        yield TextField::new('titel'); // error: unknownField
        yield TextField::new('titel')->setValue('x');
        yield TextField::new('virtual')->setTemplatePath('x.html.twig');
        yield TextField::new('virtual')->formatValue(static fn() => 'x'); // error: unknownField
        yield TextField::new('confirmation')->onlyOnForms()->setFormTypeOption('mapped', false);
        yield TextField::new('confirmation')->onlyOnForms()->setFormTypeOptions(['mapped' => false]);
        yield TextField::new('confirmation')->onlyOnForms()->setFormTypeOptions(['required' => false]); // error: unknownField
        yield TextField::new('published');
        yield TextField::new('createdAt');
        yield TextField::new('summary');
        yield TextField::new('hidden'); // error: unknownField
        yield AssociationField::new('author');
        yield TextField::new('author.name');
        yield TextField::new('author.address.city');
        yield TextField::new('author.surname'); // error: unknownField
        yield TextField::new('title.any');
        yield TextField::new(propertyName: 'titel'); // error: unknownField
        foreach (['title', 'titel'] as $name) {
            yield TextField::new($name);
        }
        $field = TextField::new('later');
        $field->setValue('x');
        yield $field;
        $wrong = TextField::new('wrong'); // error: unknownField
        yield $wrong->setLabel('Wrong');
    }
}

final class MagicController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Magic::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('anything');
    }
}

final class AnimalController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Animal::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('onlyInDogs');
    }
}
