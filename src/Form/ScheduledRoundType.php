<?php

namespace App\Form;

use App\Entity\PatrolRoute;
use App\Entity\ScheduledRound;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ScheduledRoundType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('route', EntityType::class, [
                'class' => PatrolRoute::class,
                'choice_label' => 'name',
                'label' => 'Parcours de ronde',
                'query_builder' => function (\Doctrine\ORM\EntityRepository $er) {
                    return $er->createQueryBuilder('r')
                        ->where('r.isActive = :active')
                        ->setParameter('active', true)
                        ->orderBy('r.name', 'ASC');
                },
                'constraints' => [
                    new Assert\NotBlank(),
                ],
            ])
            ->add('scheduledTime', TimeType::class, [
                'label' => 'Heure prévue',
                'widget' => 'single_text',
                'constraints' => [
                    new Assert\NotBlank(),
                ],
            ])
            ->add('toleranceMinutes', IntegerType::class, [
                'label' => 'Tolérance (minutes)',
                'data' => 60,
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Range(min: 0, max: 480),
                ],
                'help' => 'Fenêtre de temps avant/après l\'heure prévue (défaut: 60 min)',
            ])
            ->add('recurringPattern', TextType::class, [
                'label' => 'Récurrence',
                'required' => false,
                'help' => 'Ex: "daily", "mon,wed,fri", ou laisser vide pour une seule fois',
            ])
            ->add('agents', EntityType::class, [
                'class' => User::class,
                'choice_label' => function (User $user) {
                    return $user->getPrenom() . ' ' . $user->getNom();
                },
                'label' => 'Agents assignés (optionnel)',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'help' => 'Laissez vide pour que tous les utilisateurs puissent effectuer cette ronde',
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Active',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ScheduledRound::class,
        ]);
    }
}
