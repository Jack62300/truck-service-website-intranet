<?php

namespace App\Form;

use App\Entity\User;
use App\Entity\Fonction;
use App\Form\DataTransformer\RolesToArrayTransformer;
use App\Security\Permission;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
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
                        'Rondier' => 'ROLE_RONDIER',
                        'Support' => 'ROLE_SUPPORT',
                        'Chef d\'équipe' => 'ROLE_CHEF_EQUIPE',
                        'Comptabilité' => 'ROLE_COMPTA',
                        'Bureau' => 'ROLE_BUREAU',
                        'Administrateur' => 'ROLE_ADMIN',
                    ],
                    'multiple' => false,
                    'expanded' => false,
                    'label' => 'Rôle de base',
                    'help' => 'Le rôle définit les permissions par défaut. Les permissions supplémentaires ci-dessous peuvent étendre ces droits.',
                ])

                ->add('permissions', ChoiceType::class, [
                    'choices' => $this->getFlatPermissionChoices(),
                    'multiple' => true,
                    'expanded' => true,
                    'required' => false,
                    'label' => 'Permissions supplémentaires',
                    'help' => 'Ces permissions s\'ajoutent à celles accordées par le rôle de base.',
                    'choice_attr' => function($choice, $key, $value) {
                        // Ajouter le groupe comme attribut data pour le rendu
                        $group = $this->getPermissionGroup($value);
                        return ['data-group' => $group];
                    },
                ])

                ->add('isActive', ChoiceType::class, [
                    'label' => 'Compte actif',
                    'choices' => [
                        'Actif' => true,
                        'Inactif' => false,
                    ],
                    'expanded' => true,
                    'multiple' => false,
                ])

                ->add('allowedSectors', ChoiceType::class, [
                    'label' => 'Secteurs autorisés',
                    'choices' => [
                        'Exploitation' => User::SECTOR_EXPLOITATION,
                        'Sécurité' => User::SECTOR_SECURITE,
                        'Administration (Accès total)' => User::SECTOR_ADMINISTRATION,
                    ],
                    'multiple' => true,
                    'expanded' => true,
                    'required' => true,
                    'help' => 'Sélectionnez les secteurs auxquels cet utilisateur peut se connecter. Administration donne accès à tous les secteurs.',
                ]);

            // Fix roles (array <-> string)
            $builder->get('roles')->addModelTransformer(new RolesToArrayTransformer());
        }
    }

    /**
     * Génère les choix de permissions à plat (label => value).
     */
    private function getFlatPermissionChoices(): array
    {
        $choices = [];
        foreach (Permission::getGrouped() as $group => $permissions) {
            foreach ($permissions as $permission => $label) {
                $choices[$label] = $permission;
            }
        }
        return $choices;
    }

    /**
     * Retourne le groupe d'une permission.
     */
    private function getPermissionGroup(string $permission): string
    {
        foreach (Permission::getGrouped() as $group => $permissions) {
            if (array_key_exists($permission, $permissions)) {
                return $group;
            }
        }
        return 'Autre';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'admin_mode' => false,
        ]);
    }
}
