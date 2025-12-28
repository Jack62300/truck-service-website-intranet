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

class TaskAdminType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Titre'])
            ->add('scheduledAt', DateTimeType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'model_timezone' => 'UTC',
                'view_timezone'  => 'Europe/Paris',
            ])
            ->add('startedAt', DateTimeType::class, ['label' => 'Heure début', 'widget' => 'single_text', 'required' => false, 'model_timezone' => 'UTC', 'view_timezone'  => 'Europe/Paris',])
            ->add('endedAt', DateTimeType::class, ['label' => 'Heure fin', 'widget' => 'single_text', 'required' => false, 'model_timezone' => 'UTC', 'view_timezone'  => 'Europe/Paris',])
            ->add('agent1', TextType::class, ['label' => 'Agent 1'])
            ->add('agent2', TextType::class, ['label' => 'Agent 2', 'required' => false])
            ->add('agent3', TextType::class, ['label' => 'Agent 3', 'required' => false])
            ->add('shift', ChoiceType::class, [
                'label' => 'Poste',
                'choices' => ['Jour' => Tasks::SHIFT_DAY, 'Nuit' => Tasks::SHIFT_NIGHT],
            ])
            ->add('technicalSummary', ChoiceType::class, [
                'label' => 'Synthèse technique',
                'choices' => [
                    'À compléter' => Tasks::TECH_NONE,
                    'Non fait' => Tasks::TECH_NON_FAIT,
                    'En cours de contrôle' => Tasks::TECH_EN_COURS_CONTROLE,
                ],
            ])
            ->add('controlStatus', ChoiceType::class, [
                'label' => 'Contrôle (admin)',
                'choices' => [
                    'En attente' => Tasks::CTRL_PENDING,
                    'OK' => Tasks::CTRL_OK,
                    'Non conforme pointeuse' => Tasks::CTRL_NON_CONFORME_POINTEUSE,
                ],
            ])
            ->add('pointeuseStatus', ChoiceType::class, [
                'label' => 'Statut pointeuse',
                'choices' => [
                    'Tâche parfaite' => Tasks::POINTEUSE_PARFAITE,
                    'Tâche non conforme' => Tasks::POINTEUSE_NON_CONFORME,
                ],
            ])
            ->add('locked', ChoiceType::class, [
                'label' => 'Verrouillée',
                'choices' => ['Non' => false, 'Oui' => true],
            ])
            ->add('notes', TextareaType::class, ['label' => 'Notes', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Tasks::class]);
    }
}
