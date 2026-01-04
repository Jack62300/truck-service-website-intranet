<?php

namespace App\Form;

use App\Entity\ParkingSpot;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

class ParkingSpotAssignType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('plate', TextType::class, [
                'required' => true,
                'label' => 'Plaque',
                'attr' => ['placeholder' => 'Ex: CB5660TT'],
            ])
            ->add('isCalle', CheckboxType::class, [
                'required' => false,
                'label' => 'Calle prêtée ?',
            ])
            ->add('company', TextType::class, [
                'required' => false,
                'label' => 'Compagnie (optionnel)',
                'attr' => ['placeholder' => 'Ex: Discordia (sinon vide = Autre)'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ParkingSpot::class,
        ]);
    }
}
