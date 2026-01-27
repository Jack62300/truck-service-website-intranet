<?php

namespace App\Form;

use App\Entity\QuickAccessButton;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Image;

class QuickAccessButtonType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'quick_access.form.name',
                'attr' => [
                    'placeholder' => 'quick_access.form.name_placeholder',
                    'class' => 'form-control',
                ],
            ])
            ->add('url', UrlType::class, [
                'label' => 'quick_access.form.url',
                'attr' => [
                    'placeholder' => 'https://example.com',
                    'class' => 'form-control',
                ],
            ])
            ->add('logoFile', FileType::class, [
                'label' => 'quick_access.form.logo',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new Image([
                        'maxSize' => '2M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/gif',
                            'image/webp',
                            'image/svg+xml',
                        ],
                        'mimeTypesMessage' => 'quick_access.form.logo_invalid_type',
                    ]),
                ],
                'attr' => [
                    'accept' => 'image/*',
                    'class' => 'form-control',
                ],
            ])
            ->add('position', IntegerType::class, [
                'label' => 'quick_access.form.position',
                'attr' => [
                    'min' => 0,
                    'class' => 'form-control',
                ],
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'quick_access.form.is_active',
                'required' => false,
                'attr' => [
                    'class' => 'form-check-input',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => QuickAccessButton::class,
        ]);
    }
}
