<?php

namespace App\Form;

use App\Entity\DriverBan;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class DriverBanType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('plate', TextType::class, [
                'label' => 'Plaque d\'immatriculation',
                'attr' => [
                    'placeholder' => 'Ex: AB-123-CD',
                    'maxlength' => 20,
                    'class' => 'form-input',
                ],
            ])
            ->add('company', TextType::class, [
                'label' => 'Compagnie',
                'attr' => [
                    'placeholder' => 'Nom de la société de transport',
                    'class' => 'form-input',
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Nom du chauffeur',
                'attr' => [
                    'placeholder' => 'Nom de famille',
                    'class' => 'form-input',
                ],
            ])
            ->add('firstName', TextType::class, [
                'label' => 'Prénom du chauffeur',
                'attr' => [
                    'placeholder' => 'Prénom',
                    'class' => 'form-input',
                ],
            ])
            ->add('duration', IntegerType::class, [
                'label' => 'Durée du bannissement',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Laisser vide pour indéfini',
                    'min' => 1,
                    'max' => 99,
                    'class' => 'form-input',
                ],
            ])
            ->add('durationUnit', ChoiceType::class, [
                'label' => 'Unité',
                'required' => false,
                'placeholder' => '—',
                'choices' => [
                    'Mois' => DriverBan::DURATION_UNIT_MONTHS,
                    'Années' => DriverBan::DURATION_UNIT_YEARS,
                ],
                'attr' => [
                    'class' => 'form-input',
                ],
            ])
            ->add('reason', TextareaType::class, [
                'label' => 'Raison du bannissement',
                'attr' => [
                    'rows' => 5,
                    'placeholder' => 'Décrivez en détail la raison de cette demande de bannissement...',
                    'class' => 'form-textarea',
                ],
            ])
            ->add('photo', FileType::class, [
                'label' => 'Photo (optionnel)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new Assert\File([
                        'maxSize' => '10M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ],
                        'mimeTypesMessage' => 'Veuillez uploader une image valide (JPG, PNG ou WebP)',
                    ])
                ],
                'attr' => [
                    'accept' => 'image/jpeg,image/png,image/webp',
                    'class' => 'file-input',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DriverBan::class,
        ]);
    }
}
