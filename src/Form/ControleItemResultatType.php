<?php

namespace App\Form;

use App\Entity\ControleItemResultat;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ControleItemResultatType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ok', ChoiceType::class, [
                'choices' => ['OK' => true, 'Problème' => false],
                'expanded' => true,
                'multiple' => false,
            ])
            ->add('commentaire', TextareaType::class, [
                'required' => false,
                'attr' => ['rows' => 1],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ControleItemResultat::class,
        ]);
    }
}
