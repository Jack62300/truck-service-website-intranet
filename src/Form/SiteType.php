<?php

namespace App\Form;

use App\Entity\Client;
use App\Entity\Site;
use App\Repository\ClientRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SiteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du site',
                'attr' => [
                    'placeholder' => 'Nom du site de surveillance',
                    'class' => 'form-control',
                ],
            ])
            ->add('client', EntityType::class, [
                'class' => Client::class,
                'label' => 'Client / Télésurveillance',
                'choice_label' => function (Client $client) {
                    return $client->getName() . ' (' . $client->getTypeLabel() . ')';
                },
                'query_builder' => function (ClientRepository $repo) {
                    return $repo->createQueryBuilder('c')
                        ->where('c.isActive = true')
                        ->orderBy('c.name', 'ASC');
                },
                'placeholder' => 'Sélectionner un client',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('address', TextareaType::class, [
                'label' => 'Adresse',
                'required' => false,
                'attr' => [
                    'rows' => 2,
                    'placeholder' => 'Adresse du site',
                    'class' => 'form-control',
                ],
            ])
            ->add('postalCode', TextType::class, [
                'label' => 'Code postal',
                'required' => false,
                'attr' => [
                    'placeholder' => '75001',
                    'class' => 'form-control',
                ],
            ])
            ->add('city', TextType::class, [
                'label' => 'Ville',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Paris',
                    'class' => 'form-control',
                ],
            ])
            ->add('contactName', TextType::class, [
                'label' => 'Contact sur site',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Nom du responsable',
                    'class' => 'form-control',
                ],
            ])
            ->add('contactEmail', EmailType::class, [
                'label' => 'Email',
                'required' => false,
                'attr' => [
                    'placeholder' => 'contact@site.com',
                    'class' => 'form-control',
                ],
            ])
            ->add('contactPhone', TextType::class, [
                'label' => 'Téléphone',
                'required' => false,
                'attr' => [
                    'placeholder' => '01 23 45 67 89',
                    'class' => 'form-control',
                ],
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Notes',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Instructions, codes d\'accès, etc.',
                    'class' => 'form-control',
                ],
            ])
            ->add('isActive', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Actif' => true,
                    'Inactif' => false,
                ],
                'expanded' => true,
                'attr' => ['class' => 'form-check-inline-group'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Site::class,
        ]);
    }
}
