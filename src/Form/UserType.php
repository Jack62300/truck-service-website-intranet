<?php

namespace App\Form;

use App\Entity\User;
use App\Entity\Fonction;
use App\Form\DataTransformer\RolesToArrayTransformer;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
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
            ->add('email', EmailType::class, ['label' => 'form.email'])
            ->add('prenom', TextType::class, ['label' => 'form.first_name'])
            ->add('nom', TextType::class, ['label' => 'form.last_name'])
            ->add('matricule', TextType::class, ['label' => 'form.employee_id'])
            ->add('fonction', EntityType::class, [
                'class' => Fonction::class,
                'choice_label' => 'label',
                'placeholder' => 'form.select_placeholder',
                'required' => false,
                'label' => 'form.function',
            ])
            ->add('password', PasswordType::class, [
                'mapped' => false,
                'required' => $admin,
                'label' => 'form.password',
            ]);

        if ($admin) {
            $builder
               ->add('roles', ChoiceType::class, [
                    'choices' => [
                        'form.role_user' => 'ROLE_USER',
                        'form.role_rondier' => 'ROLE_RONDIER',
                        'form.role_support' => 'ROLE_SUPPORT',
                        'form.role_chef_equipe' => 'ROLE_CHEF_EQUIPE',
                        'form.role_compta' => 'ROLE_COMPTA',
                        'form.role_bureau' => 'ROLE_BUREAU',
                        'form.role_admin' => 'ROLE_ADMIN',
                    ],
                    'multiple' => false,
                    'expanded' => false,
                    'label' => 'form.base_role',
                    'help' => 'form.role_help',
                    'choice_translation_domain' => 'messages',
                ])

                // Note: Le champ 'permissions' est géré manuellement dans le template et controller
                // car il utilise des checkboxes personnalisées avec des données du RolePermissionMapper

                ->add('isActive', ChoiceType::class, [
                    'label' => 'form.account_active',
                    'choices' => [
                        'form.active' => true,
                        'form.inactive' => false,
                    ],
                    'expanded' => true,
                    'multiple' => false,
                    'choice_translation_domain' => 'messages',
                ])

                ->add('contractHours', NumberType::class, [
                    'required' => false,
                    'label' => 'Heures contrat/mois',
                    'attr' => ['placeholder' => 'Ex: 151'],
                ])

                ->add('allowedSectors', ChoiceType::class, [
                    'label' => 'form.allowed_sectors',
                    'choices' => [
                        'form.exploitation' => User::SECTOR_EXPLOITATION,
                        'form.security' => User::SECTOR_SECURITE,
                        'form.administration_full' => User::SECTOR_ADMINISTRATION,
                    ],
                    'multiple' => true,
                    'expanded' => true,
                    'required' => true,
                    'help' => 'form.sectors_help',
                    'choice_translation_domain' => 'messages',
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
            'allow_extra_fields' => true, // Permet les champs permissions[] gérés manuellement
        ]);
    }
}
