<?php

namespace App\Form\Admin;

use App\Entity\WorkShiftConfig;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class WorkShiftConfigType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('timezone', TextType::class, ['label' => 'Timezone (IANA)', 'help' => 'Ex: Europe/Paris'])
            ->add('dayStart', TextType::class, ['label' => 'Début poste JOUR (HH:MM)'])
            ->add('nightStart', TextType::class, ['label' => 'Début poste NUIT (HH:MM)'])
            ->add('earlyStartMinutes', IntegerType::class, ['label' => 'Démarrage max AVANT (minutes)'])
            ->add('lateStartMinutes', IntegerType::class, ['label' => 'Démarrage max APRÈS (minutes)']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => WorkShiftConfig::class]);
    }
}
