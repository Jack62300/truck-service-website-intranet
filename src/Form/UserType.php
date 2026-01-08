<?php

namespace App\Form;

use App\Entity\User;
use App\Entity\Fonction;
use App\Form\DataTransformer\RolesToArrayTransformer;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $admin = (bool) $options['admin_mode'];

        $builder
            ->add('email', EmailType::class, ['label' => 'Email'])
            ->add('prenom', TextType::class, ['label' => 'Prénom'])
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('matricule', TextType::class, ['label' => 'Matricule'])
            ->add('fonction', EntityType::class, [
                'class' => Fonction::class,
                'choice_label' => 'label',
                'placeholder' => '— Sélectionner —',
                'required' => false,
                'label' => 'Fonction',
            ])
            ->add('password', PasswordType::class, [
                'mapped' => false,
                'required' => $admin,
                'label' => 'Mot de passe',
            ]);

        if ($admin) {
            $builder
               ->add('roles', ChoiceType::class, [
                    'choices' => [
                        'Utilisateur' => 'ROLE_USER',
                        'Support' => 'ROLE_SUPPORT',
                        'Chef d\'équipe' => 'ROLE_CHEF_EQUIPE',
                        'Comptabilité' => 'ROLE_COMPTA',
                        'Bureau' => 'ROLE_BUREAU',
                        'Administrateur' => 'ROLE_ADMIN',
                    ],
                    'multiple' => false,
                    'expanded' => false,
                    'label' => 'PERMISSION',
                ])

                ->add('isActive', ChoiceType::class, [
                    'label' => 'Compte actif',
                    'choices' => [
                        'Actif' => true,
                        'Inactif' => false,
                    ],
                    'expanded' => true,
                    'multiple' => false,
                ]);

            // Fix roles (array <-> string)
            $builder->get('roles')->addModelTransformer(new RolesToArrayTransformer());
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'admin_mode' => false,
        ]);
    }
}
