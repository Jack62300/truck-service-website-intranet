<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ConsumableUsageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $consumable = $options['consumable'];
        $currentStock = $consumable ? (float) $consumable->getCurrentStock() : 0;
        $unit = $consumable ? $consumable->getUnit() : '';

        $builder
            ->add('action', ChoiceType::class, [
                'label' => 'Type d\'opération',
                'choices' => [
                    'Utilisation (retrait)' => 'usage',
                    'Réapprovisionnement (ajout)' => 'restock',
                    'Ajustement manuel' => 'adjustment',
                ],
                'expanded' => true,
                'data' => 'usage',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le type d\'opération est obligatoire']),
                ],
            ])
            ->add('quantity', NumberType::class, [
                'label' => 'Quantité',
                'scale' => 2,
                'attr' => [
                    'placeholder' => "Ex: 1 $unit",
                    'step' => '0.01',
                ],
                'help' => "Stock actuel : $currentStock $unit",
                'constraints' => [
                    new Assert\NotBlank(['message' => 'La quantité est obligatoire']),
                    new Assert\Positive(['message' => 'La quantité doit être positive']),
                ],
            ])
            ->add('note', TextareaType::class, [
                'label' => 'Note (optionnelle)',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Commentaire sur cette opération...',
                ],
                'constraints' => [
                    new Assert\Length([
                        'max' => 500,
                        'maxMessage' => 'La note ne peut pas dépasser {{ limit }} caractères',
                    ]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'consumable' => null,
        ]);

        $resolver->setAllowedTypes('consumable', ['null', 'App\Entity\Consumable']);
    }
}
