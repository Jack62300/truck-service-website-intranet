<?php

namespace App\Form;

use App\Entity\PlanningShift;
use App\Entity\User;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PlanningShiftType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // ===== AGENT =====
            ->add('agent', EntityType::class, [
                'class' => User::class,
                'choice_label' => fn(User $u) =>
                    trim($u->getPrenom().' '.$u->getNom()) ?: $u->getEmail(),
                'query_builder' => function (EntityRepository $er) {
                    return $er->createQueryBuilder('u')
                        ->where('u.isActive = true')
                        ->orderBy('u.nom', 'ASC')
                        ->addOrderBy('u.prenom', 'ASC');
                },
                'label' => 'Agent',
                'required' => true,
            ])

            // ===== HORAIRES =====
            ->add('startAt', DateTimeType::class, [
                'label' => 'Début',
                'widget' => 'single_text',
                'html5' => true,
                'model_timezone' => 'Europe/Paris',
                'view_timezone' => 'Europe/Paris',
            ])
            ->add('endAt', DateTimeType::class, [
                'label' => 'Fin',
                'widget' => 'single_text',
                'html5' => true,
                'model_timezone' => 'Europe/Paris',
                'view_timezone' => 'Europe/Paris',
            ])

            // ===== MÉTIER =====
            ->add('site', TextType::class, [
                'label' => 'Site',
            ])
            ->add('poste', TextType::class, [
                'label' => 'Poste',
            ])

            // ===== STATUT =====
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Prévu' => PlanningShift::STATUT_PREVU,
                    'Confirmé' => PlanningShift::STATUT_CONFIRME,
                    'Annulé' => PlanningShift::STATUT_ANNULE,
                ],
            ])

            // ===== COMMENTAIRE =====
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaire',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PlanningShift::class,

            /**
             * IMPORTANT :
             * - En page classique → CSRF actif
             * - En AJAX (modal) → CSRF désactivable
             */
            'csrf_protection' => true,
        ]);
    }
}
