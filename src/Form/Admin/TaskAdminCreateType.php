<?php

namespace App\Form\Admin;

use App\Entity\Tasks;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TaskAdminCreateType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
            ])
            ->add('shift', ChoiceType::class, [
                'label' => 'Poste',
                'choices' => [
                    'Jour' => Tasks::SHIFT_DAY,
                    'Nuit' => Tasks::SHIFT_NIGHT,
                ],
            ])
            ->add('scheduledAt', DateTimeType::class, [
                'label' => 'Heure prévue',
                'widget' => 'single_text',
                'model_timezone' => 'UTC',
                'view_timezone'  => 'Europe/Paris',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Tasks::class,
        ]);
    }
}
