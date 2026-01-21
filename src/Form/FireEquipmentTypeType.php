<?php

namespace App\Form;

use App\Entity\FireEquipmentType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FireEquipmentTypeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'attr' => ['placeholder' => 'Ex: Extincteur, RIA, SSI, DM...'],
            ])
            ->add('code', TextType::class, [
                'label' => 'Code (abréviation)',
                'required' => false,
                'attr' => ['placeholder' => 'Ex: EXT, RIA, SSI...'],
            ])
            ->add('icon', TextType::class, [
                'label' => 'Icône FontAwesome',
                'required' => false,
                'attr' => ['placeholder' => 'Ex: fas fa-fire-extinguisher'],
            ])
            ->add('color', TextType::class, [
                'label' => 'Couleur (hex)',
                'required' => false,
                'attr' => ['placeholder' => 'Ex: #dc3545'],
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
            'data_class' => FireEquipmentType::class,
        ]);
    }
}
