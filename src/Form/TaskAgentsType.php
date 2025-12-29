<?php

namespace App\Form;

use App\Entity\Tasks;
use App\Repository\UserRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Bundle\SecurityBundle\Security;

class TaskAgentsType extends AbstractType
{
    public function __construct(
        private Security $security,
        private UserRepository $userRepository
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $this->security->getUser();
        $agent1 = $user
            ? trim($user->getPrenom() . ' ' . $user->getNom())
            : '';

        // 🔽 Liste des utilisateurs sous forme STRING
        $choices = [];
        foreach ($this->userRepository->findBy(['isActive' => true], ['prenom' => 'ASC']) as $u) {
            $label = trim($u->getPrenom() . ' ' . $u->getNom());
            $choices[$label] = $label; // label => value (string)
        }

        $builder
            ->add('agent1', TextType::class, [
                'label' => 'Agent 1',
                'data' => $agent1,
                'disabled' => true,
                'mapped' => false,
                'required' => false,
            ])

            ->add('agent2', ChoiceType::class, [
                'label' => 'Agent 2',
                'choices' => $choices,
                'placeholder' => '— Aucun —',
                'required' => false,
            ])

            ->add('agent3', ChoiceType::class, [
                'label' => 'Agent 3',
                'choices' => $choices,
                'placeholder' => '— Aucun —',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Tasks::class,
        ]);
    }
}
