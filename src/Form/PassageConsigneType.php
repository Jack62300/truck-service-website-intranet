<?php

namespace App\Form;

use App\Entity\PassageConsigne;
use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\File;

class PassageConsigneType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class)

            ->add('description', TextareaType::class)

            ->add('sector', ChoiceType::class, [
                'label' => 'Secteur',
                'choices' => [
                    'Exploitation' => User::SECTOR_EXPLOITATION,
                    'Sécurité' => User::SECTOR_SECURITE,
                ],
                'expanded' => false,
                'multiple' => false,
            ])

            ->add('photos', FileType::class, [
                'mapped' => false,
                'multiple' => true,
                'required' => false,
                'constraints' => [
                    new Count([
                        'max' => 5,
                        'maxMessage' => 'Vous pouvez ajouter au maximum {{ limit }} photos.'
                    ]),
                    new All([
                        'constraints' => [
                            new File([
                                'maxSize' => '5M',
                                'mimeTypes' => [
                                    'image/jpeg',
                                    'image/png',
                                    'image/webp'
                                ],
                                'mimeTypesMessage' => 'Formats autorisés : JPG, PNG, WEBP.'
                            ])
                        ]
                    ])
                ]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PassageConsigne::class,
        ]);
    }
}
