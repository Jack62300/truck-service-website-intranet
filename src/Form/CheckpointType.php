<?php

namespace App\Form;

use App\Entity\Checkpoint;
use App\Entity\PatrolRoute;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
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
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Checkpoint::class,
            'assigned_routes' => [],
        ]);
    }
}
