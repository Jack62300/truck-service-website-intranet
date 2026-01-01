<?php

namespace App\Form;

use App\Entity\ControleVehicule;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\File;

class ControleVehiculeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('agent', TextType::class)
            ->add('dateControle', DateTimeType::class, [
                'widget' => 'single_text',
            ])
            ->add('heurePrise', TimeType::class, [
                'widget' => 'single_text',
            ])
            ->add('heureFin', TimeType::class, [
                'required' => false,
                'widget' => 'single_text',
            ])
            ->add('resultats', CollectionType::class, [
                'entry_type' => ControleItemResultatType::class,
                'by_reference' => false,
            ])
            ->add('bruitSuspect', CheckboxType::class, ['required' => false])
            ->add('problemeFreinage', CheckboxType::class, ['required' => false])
            ->add('directionDifficile', CheckboxType::class, ['required' => false])
            ->add('observations', TextareaType::class, [
                'required' => false,
                'attr' => ['rows' => 3],
            ])
            ->add('image', FileType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Photo du véhicule',
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ],
                        'mimeTypesMessage' => 'Image JPG, PNG ou WEBP uniquement',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ControleVehicule::class,
        ]);
    }
}
