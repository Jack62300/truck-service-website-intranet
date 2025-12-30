<?php

namespace App\Form;

use App\Entity\IncidentReport;
use App\Entity\User;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class IncidentReportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', ChoiceType::class, [
                'label' => 'Type',
                'choices' => [
                    'Incident' => 'incident',
                    'Intervention' => 'intervention',
                    'Anomalie' => 'anomalie',
                    'Technique' => 'technique',
                ],
            ])

            ->add('severity', ChoiceType::class, [
                'label' => 'Gravité',
                'required' => false,
                'placeholder' => '—',
                'choices' => [
                    'Faible' => 'faible',
                    'Moyenne' => 'moyenne',
                    'Élevée' => 'elevee',
                    'Critique' => 'critique',
                ],
            ])

            ->add('title', TextType::class, [
                'label' => 'Titre du rapport',
            ])

            ->add('occurredAt', DateTimeType::class, [
                'label' => 'Date et heure',
                'widget' => 'single_text',
            ])

            ->add('location', TextType::class, [
                'label' => 'Lieu',
                'required' => false,
            ])

            ->add('vehicleRef', TextType::class, [
                'label' => 'Véhicule / Référence',
                'required' => false,
            ])

            ->add('description', TextareaType::class, [
                'label' => 'Description des faits',
                'attr' => ['rows' => 5],
            ])

            ->add('actionsTaken', TextareaType::class, [
                'label' => 'Actions effectuées',
                'required' => false,
                'attr' => ['rows' => 4],
            ])

            ->add('damages', TextareaType::class, [
                'label' => 'Dégâts',
                'required' => false,
                'attr' => ['rows' => 3],
            ])

            ->add('injuries', TextareaType::class, [
                'label' => 'Blessures',
                'required' => false,
                'attr' => ['rows' => 3],
            ])

            ->add('agents', EntityType::class, [
                'label' => 'Autres agents présents',
                'class' => User::class,
                'multiple' => true,
                'required' => false,
                'choice_label' => fn(User $u) => $u->getPrenom().' '.$u->getNom(),
                'query_builder' => fn(EntityRepository $er) =>
                    $er->createQueryBuilder('u')->orderBy('u.nom', 'ASC'),
            ])

            ->add('photos', FileType::class, [
                'label' => 'Photos (optionnel)',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'constraints' => [
                    new Assert\All([
                        new Assert\File([
                            'maxSize' => '90M',
                            'mimeTypes' => [
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                            ],
                        ])
                    ])
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => IncidentReport::class,
        ]);
    }
}
