<?php

namespace App\Form;

use App\Entity\SentEmail;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class AdminEmailType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('subject', TextType::class, [
                'label' => 'Objet',
                'attr' => [
                    'placeholder' => 'Objet de l\'email',
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'L\'objet est obligatoire']),
                ],
            ])
            ->add('template', ChoiceType::class, [
                'label' => 'Template',
                'choices' => array_flip(SentEmail::TEMPLATES),
                'attr' => [
                    'class' => 'form-control',
                ],
            ])
            ->add('recipients', TextareaType::class, [
                'label' => 'Destinataires',
                'mapped' => false,
                'attr' => [
                    'placeholder' => 'email1@example.com, email2@example.com',
                    'class' => 'form-control',
                    'rows' => 3,
                ],
                'help' => 'Séparez les adresses email par des virgules',
                'constraints' => [
                    new NotBlank(['message' => 'Au moins un destinataire est requis']),
                ],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu',
                'attr' => [
                    'placeholder' => 'Contenu de l\'email',
                    'class' => 'form-control email-content-editor',
                    'rows' => 10,
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le contenu est obligatoire']),
                ],
            ])
            // Champs Convocation
            ->add('convocationDate', DateType::class, [
                'label' => 'Date de convocation',
                'mapped' => false,
                'required' => false,
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('convocationTime', TimeType::class, [
                'label' => 'Heure',
                'mapped' => false,
                'required' => false,
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('convocationPerson', TextType::class, [
                'label' => 'Personne à rencontrer',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'placeholder' => 'Nom de la personne',
                    'class' => 'form-control',
                ],
            ])
            // Champs Réunion
            ->add('reunionDate', DateType::class, [
                'label' => 'Date de la réunion',
                'mapped' => false,
                'required' => false,
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('reunionTime', TimeType::class, [
                'label' => 'Heure',
                'mapped' => false,
                'required' => false,
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('reunionLocation', TextType::class, [
                'label' => 'Lieu',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'placeholder' => 'Lieu de la réunion',
                    'class' => 'form-control',
                ],
            ])
            // Champs Note de service
            ->add('noteServiceContent', TextareaType::class, [
                'label' => 'Contenu de la note de service',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'placeholder' => 'Contenu officiel de la note de service...',
                    'class' => 'form-control',
                    'rows' => 8,
                ],
            ])
            ->add('attachments', FileType::class, [
                'label' => 'Pièces jointes',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'attr' => [
                    'class' => 'form-control',
                    'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.gif',
                ],
                'constraints' => [
                    new All([
                        'constraints' => [
                            new File([
                                'maxSize' => '10M',
                                'mimeTypes' => [
                                    'application/pdf',
                                    'application/msword',
                                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                    'application/vnd.ms-excel',
                                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                    'image/png',
                                    'image/jpeg',
                                    'image/gif',
                                ],
                                'mimeTypesMessage' => 'Format de fichier non autorisé',
                            ]),
                        ],
                    ]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SentEmail::class,
        ]);
    }
}
