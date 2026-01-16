<?php

namespace App\Form;

use App\Entity\NicolinCount;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Formulaire pour ajouter le total Nicolin à un comptage validé
 */
class NicolinTotalType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('totalNicolin', IntegerType::class, [
                'label' => 'Total compté par Nicolin',
                'required' => true,
                'attr' => [
                    'class' => 'form-control form-control-lg',
                    'min' => 0,
                    'placeholder' => 'Nombre de containers',
                    'autofocus' => true,
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'Veuillez entrer le total Nicolin'),
                    new Assert\PositiveOrZero(message: 'Le nombre doit être positif ou zéro'),
                ],
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Observations complémentaires',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 3,
                    'placeholder' => 'Notes ou observations sur le comptage Nicolin (optionnel)',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => NicolinCount::class,
        ]);
    }
}
