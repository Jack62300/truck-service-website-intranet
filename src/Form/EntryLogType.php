<?php

namespace App\Form;

use App\Entity\EntryLog;
use App\Entity\EntryType;
use App\Entity\EntryMotif;
use Symfony\Bridge\Doctrine\Form\Type\EntityType as DoctrineEntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EntryLogType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class)
            ->add('prenom', TextType::class)
            ->add('fonction', TextType::class)
            ->add('plaque', TextType::class)
            ->add('modeleVehicule', TextType::class)

            // ✅ CORRECTION ICI
            ->add('typeEntree', DoctrineEntityType::class, [
                'class' => EntryType::class,
                'choice_label' => 'name',
                'placeholder' => 'Sélectionner un type',
            ])

            // ✅ ET ICI
            ->add('motif', DoctrineEntityType::class, [
                'class' => EntryMotif::class,
                'choice_label' => 'label',
                'placeholder' => 'Sélectionner un motif',
            ])

            ->add('badgeVisiteur', CheckboxType::class, [
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EntryLog::class,
        ]);
    }
}
