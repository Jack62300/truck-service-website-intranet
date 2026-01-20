<?php

namespace App\Form;

use App\Entity\SiteKey;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SiteKeyType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('plombNumber', TextType::class, [
                'label' => 'Numéro de plomb',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex: PLB-123',
                    'class' => 'form-control',
                ],
            ])
            ->add('label', TextType::class, [
                'label' => 'Intitulé (ce que ça ouvre)',
                'attr' => [
                    'placeholder' => 'Ex: Portail principal',
                    'class' => 'form-control',
                ],
            ])
            ->add('reference', TextType::class, [
                'label' => 'Référence de la clé',
                'attr' => [
                    'placeholder' => 'Ex: CLE-001',
                    'class' => 'form-control',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SiteKey::class,
        ]);
    }
}
