<?php

namespace App\Form;

use App\Entity\NicolinCount;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class NicolinCountType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('countDate', DateType::class, [
                'label' => 'Date du comptage',
                'widget' => 'single_text',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                ],
            ])
            ->add('countP1', IntegerType::class, [
                'label' => 'Containers P1',
                'required' => true,
                'attr' => [
                    'class' => 'form-control count-input',
                    'min' => 0,
                    'placeholder' => '0',
                ],
                'constraints' => [
                    new Assert\PositiveOrZero(message: 'Le nombre doit être positif ou zéro'),
                ],
            ])
            ->add('countP2', IntegerType::class, [
                'label' => 'Containers P2',
                'required' => true,
                'attr' => [
                    'class' => 'form-control count-input',
                    'min' => 0,
                    'placeholder' => '0',
                ],
                'constraints' => [
                    new Assert\PositiveOrZero(message: 'Le nombre doit être positif ou zéro'),
                ],
            ])
            ->add('countLog', IntegerType::class, [
                'label' => 'Containers LOG',
                'required' => true,
                'attr' => [
                    'class' => 'form-control count-input',
                    'min' => 0,
                    'placeholder' => '0',
                ],
                'constraints' => [
                    new Assert\PositiveOrZero(message: 'Le nombre doit être positif ou zéro'),
                ],
            ])
            ->add('countWashStation', IntegerType::class, [
                'label' => 'Containers Station de lavage',
                'required' => true,
                'attr' => [
                    'class' => 'form-control count-input',
                    'min' => 0,
                    'placeholder' => '0',
                ],
                'constraints' => [
                    new Assert\PositiveOrZero(message: 'Le nombre doit être positif ou zéro'),
                ],
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Observations',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 3,
                    'placeholder' => 'Notes ou observations (optionnel)',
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
