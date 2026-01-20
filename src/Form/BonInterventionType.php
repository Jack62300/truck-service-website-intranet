<?php

namespace App\Form;

use App\Entity\BonIntervention;
use App\Entity\Site;
use App\Entity\User;
use App\Repository\SiteRepository;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BonInterventionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isAdmin = $options['is_admin'] ?? false;

        $builder
            ->add('site', EntityType::class, [
                'class' => Site::class,
                'label' => 'Site d\'intervention',
                'choice_label' => function (Site $site) {
                    return $site->getName() . ' - ' . $site->getClient()->getName();
                },
                'query_builder' => function (SiteRepository $repo) {
                    return $repo->createQueryBuilder('s')
                        ->leftJoin('s.client', 'c')
                        ->where('s.isActive = true')
                        ->andWhere('c.isActive = true')
                        ->orderBy('c.name', 'ASC')
                        ->addOrderBy('s.name', 'ASC');
                },
                'placeholder' => 'Sélectionner un site',
                'attr' => ['class' => 'form-select'],
                'group_by' => function (Site $site) {
                    return $site->getClient()->getName();
                },
            ])
            ->add('date', DateType::class, [
                'label' => 'Date d\'intervention',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('timeStart', TimeType::class, [
                'label' => 'Heure de début',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('timeEnd', TimeType::class, [
                'label' => 'Heure de fin',
                'required' => false,
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('interventionType', ChoiceType::class, [
                'label' => 'Type d\'intervention',
                'choices' => BonIntervention::TYPES,
                'placeholder' => 'Sélectionner un type',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description de l\'intervention',
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Décrivez l\'intervention effectuée...',
                    'class' => 'form-control',
                ],
            ])
            ->add('materialsUsed', TextareaType::class, [
                'label' => 'Équipements / Matériels',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Équipements utilisés, véhicule, etc.',
                    'class' => 'form-control',
                ],
            ])
            ->add('observations', TextareaType::class, [
                'label' => 'Observations',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Observations complémentaires...',
                    'class' => 'form-control',
                ],
            ])
            ->add('clientSignerName', TextType::class, [
                'label' => 'Nom du signataire client',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Nom de la personne ayant signé pour le client',
                    'class' => 'form-control',
                ],
            ])
            ->add('clientSignature', HiddenType::class, [
                'required' => false,
            ])
            ->add('agentSignature', HiddenType::class, [
                'required' => true,
            ]);

        // Admin-only fields
        if ($isAdmin) {
            $builder
                ->add('agent', EntityType::class, [
                    'class' => User::class,
                    'label' => 'Agent intervenant',
                    'choice_label' => function (User $user) {
                        return $user->getPrenom() . ' ' . $user->getNom();
                    },
                    'query_builder' => function (UserRepository $repo) {
                        return $repo->createQueryBuilder('u')
                            ->where('u.isActive = true')
                            ->orderBy('u.nom', 'ASC')
                            ->addOrderBy('u.prenom', 'ASC');
                    },
                    'placeholder' => 'Sélectionner un agent',
                    'attr' => ['class' => 'form-select'],
                ])
                ->add('status', ChoiceType::class, [
                    'label' => 'Statut',
                    'choices' => BonIntervention::STATUSES,
                    'attr' => ['class' => 'form-select'],
                ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BonIntervention::class,
            'is_admin' => false,
        ]);
    }
}
