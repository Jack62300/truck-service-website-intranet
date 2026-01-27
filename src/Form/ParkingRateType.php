<?php

namespace App\Form;

use App\Entity\ParkingRate;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class ParkingRateType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'parking_rate.form.name',
                'constraints' => [
                    new NotBlank(['message' => 'Le nom est obligatoire']),
                ],
                'attr' => [
                    'placeholder' => 'Ex: Forfait 24h, Forfait semaine...',
                ],
            ])
            ->add('price', MoneyType::class, [
                'label' => 'parking_rate.form.price',
                'currency' => 'EUR',
                'constraints' => [
                    new NotBlank(['message' => 'Le prix est obligatoire']),
                    new PositiveOrZero(['message' => 'Le prix doit être positif']),
                ],
            ])
            ->add('description', TextType::class, [
                'label' => 'parking_rate.form.description',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Description optionnelle...',
                ],
            ])
            ->add('minHours', IntegerType::class, [
                'label' => 'parking_rate.form.min_hours',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex: 4',
                ],
            ])
            ->add('maxHours', IntegerType::class, [
                'label' => 'parking_rate.form.max_hours',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex: 9',
                ],
            ])
            ->add('position', IntegerType::class, [
                'label' => 'parking_rate.form.position',
                'constraints' => [
                    new PositiveOrZero(['message' => 'La position doit être positive']),
                ],
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'parking_rate.form.is_active',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ParkingRate::class,
        ]);
    }
}
