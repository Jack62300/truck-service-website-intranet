<?php

namespace App\Form;

use App\Entity\FireEquipment;
use App\Entity\FireEquipmentType as EquipmentType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FireEquipmentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', EntityType::class, [
                'class' => EquipmentType::class,
                'label' => 'Type d\'équipement',
                'choice_label' => 'name',
                'placeholder' => 'Sélectionner un type',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('number', TextType::class, [
                'label' => 'Numéro',
                'attr' => ['placeholder' => 'Ex: 001, A12...'],
            ])
            ->add('sector', TextType::class, [
                'label' => 'Secteur',
                'attr' => ['placeholder' => 'Ex: Hall A, Parking P1...'],
            ])
            ->add('location', TextType::class, [
                'label' => 'Emplacement précis',
                'required' => false,
                'attr' => ['placeholder' => 'Ex: Près de l\'entrée principale...'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Description ou remarques...',
                ],
            ])
            ->add('lastMaintenanceDate', DateType::class, [
                'label' => 'Dernière maintenance',
                'widget' => 'single_text',
                'required' => false,
            ])
            ->add('nextMaintenanceDate', DateType::class, [
                'label' => 'Prochaine maintenance',
                'widget' => 'single_text',
                'required' => false,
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
            'data_class' => FireEquipment::class,
        ]);
    }
}
