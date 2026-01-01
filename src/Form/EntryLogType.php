<?php

namespace App\Form;

use App\Entity\EntryLog;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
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
            ->add('typeEntree', ChoiceType::class, [
                'choices' => [
                    'LOG' => 'LOG',
                    'PARK' => 'PARK',
                    'LAVAGE' => 'LAVAGE',
                ],
            ])
            ->add('motif', ChoiceType::class, [
                'choices' => [
                    'Livraison' => 'Livraison',
                    'Maintenance' => 'Maintenance',
                    'Visite client' => 'Visite client',
                    'Prestataire' => 'Prestataire',
                    'Rendez-Vous' => 'Rendez_vous',
                    'Autre' => 'Autre',
                ],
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
