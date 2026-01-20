<?php

namespace App\Form;

use App\Entity\Checkpoint;
use App\Entity\Client;
use App\Entity\PatrolRoute;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class CheckpointType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('identifier', TextType::class, [
                'label' => 'Identifiant unique',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 100),
                ],
                'help' => 'Identifiant unique (ex: TWV-PARK-ENTREE)',
            ])
            ->add('label', TextType::class, [
                'label' => 'Libellé',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type',
                'choices' => [
                    'Départ' => Checkpoint::TYPE_START,
                    'Point de contrôle' => Checkpoint::TYPE_CHECKPOINT,
                    'Arrivée' => Checkpoint::TYPE_END,
                ],
                'constraints' => [
                    new Assert\NotBlank(),
                ],
            ])
            ->add('sector', ChoiceType::class, [
                'label' => 'Secteur',
                'choices' => [
                    'Exploitation' => User::SECTOR_EXPLOITATION,
                    'Sécurité' => User::SECTOR_SECURITE,
                ],
                'attr' => ['class' => 'form-select', 'id' => 'checkpoint_sector'],
            ])
            ->add('instructions', TextareaType::class, [
                'label' => 'Instructions',
                'required' => false,
                'attr' => ['rows' => 6],
                'help' => 'Instructions détaillées pour ce point de contrôle',
            ])
            ->add('routes', EntityType::class, [
                'class' => PatrolRoute::class,
                'choice_label' => 'name',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'mapped' => false,
                'label' => 'Parcours de ronde',
                'help' => 'Sélectionnez les parcours auxquels ce point sera assigné',
                'data' => $options['assigned_routes'] ?? [],
            ]);

        // Ajoute le champ client dynamiquement si secteur = securite
        $formModifier = function (FormInterface $form, ?string $sector) {
            if ($sector === User::SECTOR_SECURITE) {
                $form->add('client', EntityType::class, [
                    'class' => Client::class,
                    'label' => 'Client',
                    'choice_label' => 'name',
                    'placeholder' => 'Sélectionner un client',
                    'required' => true,
                    'attr' => ['class' => 'form-select'],
                    'constraints' => [
                        new Assert\NotBlank(['message' => 'Le client est requis pour le secteur sécurité']),
                    ],
                ]);
            } else {
                if ($form->has('client')) {
                    $form->remove('client');
                }
            }
        };

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($formModifier) {
            $data = $event->getData();
            $formModifier($event->getForm(), $data?->getSector());
        });

        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) use ($formModifier) {
            $data = $event->getData();
            $formModifier($event->getForm(), $data['sector'] ?? null);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Checkpoint::class,
            'assigned_routes' => [],
        ]);
    }
}
