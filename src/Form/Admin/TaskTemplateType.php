<?php

namespace App\Form\Admin;

use App\Entity\TaskTemplate;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TaskTemplateType extends AbstractType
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
                    'Jour' => TaskTemplate::SHIFT_DAY,
                    'Nuit' => TaskTemplate::SHIFT_NIGHT,
                ],
            ])
            ->add('plannedTime', TimeType::class, [
                'label' => 'Heure prévue (quotidien)',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'with_seconds' => false,

                // ✅ time-only : pour éviter les warnings Symfony TZ, on garde model/view identiques
                // et on affiche en twig SANS timezone.
                'model_timezone' => 'UTC',
                'view_timezone'  => 'UTC',
            ])
            ->add('hasPointage', CheckboxType::class, [
                'label' => 'Cette tâche est pointée (ronde pointeuse)',
                'required' => false,
            ])
            ->add('active', CheckboxType::class, [
                'label' => 'Actif',
                'required' => false,
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Notes (optionnel)',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TaskTemplate::class,
        ]);
    }
}
