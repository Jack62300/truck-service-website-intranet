<?php

namespace App\Form;

use App\Entity\BlockageType;
use App\Entity\TruckBlockage;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TruckBlockageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('truckPlate', TextType::class, [
                'label' => 'Plaque du camion',
                'attr' => [
                    'placeholder' => 'Ex: AB-123-CD',
                    'maxlength' => 20,
                ],
            ])
            ->add('blockageType', EntityType::class, [
                'class' => BlockageType::class,
                'choice_label' => 'name',
                'label' => 'Type de blocage',
                'placeholder' => 'Sélectionner un type...',
                'required' => false,
                'query_builder' => function (\App\Repository\BlockageTypeRepository $repo) {
                    return $repo->createQueryBuilder('bt')
                        ->andWhere('bt.isActive = true')
                        ->orderBy('bt.name', 'ASC');
                },
            ])
            ->add('reason', TextareaType::class, [
                'label' => 'Raison du blocage',
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Décrivez pourquoi le camion est bloqué...',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => TruckBlockage::class,
        ]);
    }
}