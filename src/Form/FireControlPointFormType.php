<?php

namespace App\Form;

use App\Entity\FireControlPoint;
use App\Entity\FireEquipmentType;
use App\Repository\FireEquipmentTypeRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FireControlPointFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du point de contrôle',
                'attr' => ['placeholder' => 'Ex: Vérifier la pression'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Instructions détaillées',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex: L\'aiguille doit être dans la zone verte...',
                    'rows' => 3,
                ],
            ])
            ->add('type', EntityType::class, [
                'label' => 'Type d\'équipement',
                'class' => FireEquipmentType::class,
                'query_builder' => fn(FireEquipmentTypeRepository $repo) => $repo->createQueryBuilder('t')
                    ->where('t.isActive = true')
                    ->orderBy('t.name', 'ASC'),
                'choice_label' => 'name',
                'placeholder' => 'Sélectionner un type',
            ])
            ->add('isRequired', CheckboxType::class, [
                'label' => 'Obligatoire',
                'required' => false,
                'help' => 'Si coché, ce point de contrôle devra être vérifié lors de chaque contrôle',
            ])
            ->add('displayOrder', IntegerType::class, [
                'label' => 'Ordre d\'affichage',
                'attr' => ['min' => 0],
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Actif',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FireControlPoint::class,
        ]);
    }
}
