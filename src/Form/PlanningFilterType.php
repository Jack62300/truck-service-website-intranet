<?php

namespace App\Form;

use App\Entity\PlanningShift;
use App\Entity\User;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PlanningFilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->setMethod('GET')
            ->add('agent', EntityType::class, [
                'class' => User::class,
                'required' => false,
                'placeholder' => 'Tous',
                'choice_label' => function (User $u) {
                    return method_exists($u, 'getFullName') ? $u->getFullName() : $u->getUserIdentifier();
                },
                'query_builder' => fn(EntityRepository $er) => $er->createQueryBuilder('u')->orderBy('u.email', 'ASC'),
                'label' => 'Agent',
            ])
            ->add('from', DateType::class, [
                'required' => false,
                'widget' => 'single_text',
                'label' => 'Du',
            ])
            ->add('to', DateType::class, [
                'required' => false,
                'widget' => 'single_text',
                'label' => 'Au',
            ])
            ->add('site', TextType::class, [
                'required' => false,
                'label' => 'Site',
            ])
            ->add('poste', TextType::class, [
                'required' => false,
                'label' => 'Poste',
            ])
            ->add('statut', ChoiceType::class, [
                'required' => false,
                'placeholder' => 'Tous',
                'label' => 'Statut',
                'choices' => [
                    'Prévu' => PlanningShift::STATUT_PREVU,
                    'Confirmé' => PlanningShift::STATUT_CONFIRME,
                    'Annulé' => PlanningShift::STATUT_ANNULE,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => false,
        ]);
    }
}
