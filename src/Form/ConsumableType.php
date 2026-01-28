<?php

namespace App\Form;

use App\Entity\Consumable;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ConsumableType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du consommable',
                'attr' => [
                    'placeholder' => 'Ex: Sacs de sel chaufferie',
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le nom est obligatoire']),
                    new Assert\Length([
                        'max' => 100,
                        'maxMessage' => 'Le nom ne peut pas dépasser {{ limit }} caractères',
                    ]),
                ],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type de consommable',
                'choices' => [
                    'Compteur en sacs' => 'sac',
                    'Pourcentage (%)' => 'percentage',
                    'Mesure en degrés (°)' => 'degree',
                    'Compteur en litres' => 'liter',
                    'Compteur en kg' => 'kg',
                    'Compteur générique' => 'count',
                ],
                'placeholder' => 'Sélectionnez un type',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le type est obligatoire']),
                ],
            ])
            ->add('unit', ChoiceType::class, [
                'label' => 'Unité',
                'choices' => [
                    'Sacs' => 'sacs',
                    'Pourcentage (%)' => '%',
                    'Degrés (°)' => '°',
                    'Degrés Celsius (°C)' => '°C',
                    'Litres (L)' => 'L',
                    'Millilitres (mL)' => 'mL',
                    'Kilogrammes (kg)' => 'kg',
                    'Grammes (g)' => 'g',
                    'Unités' => 'unités',
                    'Pièces' => 'pièces',
                    'Mètres (m)' => 'm',
                    'Centimètres (cm)' => 'cm',
                    'Bars (pression)' => 'bar',
                ],
                'placeholder' => 'Sélectionnez une unité',
                'required' => false,
            ])
            ->add('currentStock', NumberType::class, [
                'label' => 'Stock actuel',
                'scale' => 2,
                'attr' => [
                    'placeholder' => 'Ex: 20',
                    'step' => '0.01',
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le stock actuel est obligatoire']),
                    new Assert\PositiveOrZero(['message' => 'Le stock doit être positif ou zéro']),
                ],
            ])
            ->add('initialStock', NumberType::class, [
                'label' => 'Stock initial (optionnel)',
                'scale' => 2,
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex: 50',
                    'step' => '0.01',
                ],
                'help' => 'Permet de calculer le pourcentage de stock restant',
                'constraints' => [
                    new Assert\PositiveOrZero(['message' => 'Le stock initial doit être positif ou zéro']),
                ],
            ])
            ->add('alertThreshold', NumberType::class, [
                'label' => 'Seuil d\'alerte (optionnel)',
                'scale' => 2,
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex: 5',
                    'step' => '0.01',
                ],
                'help' => 'Vous serez alerté quand le stock atteint ce niveau',
                'constraints' => [
                    new Assert\PositiveOrZero(['message' => 'Le seuil d\'alerte doit être positif ou zéro']),
                ],
            ])
            ->add('location', TextType::class, [
                'label' => 'Lieu de stockage',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex: Chaufferie',
                ],
                'constraints' => [
                    new Assert\Length([
                        'max' => 255,
                        'maxMessage' => 'Le lieu ne peut pas dépasser {{ limit }} caractères',
                    ]),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Informations complémentaires...',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Consumable::class,
        ]);
    }
}
