<?php

namespace App\Form\Admin;

use App\Entity\Tasks;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TaskAdminFullType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class)

            ->add('scheduledAt', DateTimeType::class, [
                'label' => 'Heure prévue',
                'widget' => 'single_text',
                 'model_timezone' => 'UTC',
                'view_timezone'  => 'Europe/Paris',
            ])

            ->add('startedAt', DateTimeType::class, [
                'label' => 'Début',
                'widget' => 'single_text',
                'required' => false,
                 'model_timezone' => 'UTC',
                'view_timezone'  => 'Europe/Paris',
            ])

            ->add('endedAt', DateTimeType::class, [
                'label' => 'Fin',
                'widget' => 'single_text',
                'required' => false,
                'model_timezone' => 'UTC',
                'view_timezone'  => 'Europe/Paris',
            ])

            ->add('agent1', TextType::class)
            ->add('agent2', TextType::class, ['required' => false])
            ->add('agent3', TextType::class, ['required' => false])

            ->add('controlStatus', ChoiceType::class, [
                'choices' => [
                    'En attente' => Tasks::CTRL_PENDING,
                    'OK' => Tasks::CTRL_OK,
                    'Non conforme pointeuse' => Tasks::CTRL_NON_CONFORME_POINTEUSE,
                ],
            ])

            ->add('pointageStatus', ChoiceType::class, [
                'label' => 'Statut du pointage',
                'choices' => [
                    'Aucun' => Tasks::POINTAGE_NONE,
                    'À contrôler' => Tasks::POINTAGE_TO_CONTROL,
                    'Conforme' => Tasks::POINTAGE_OK,
                    'Non conforme' => Tasks::POINTAGE_KO,
                ],
            ])

            ->add('notes', TextareaType::class, ['required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Tasks::class,
        ]);
    }
}
