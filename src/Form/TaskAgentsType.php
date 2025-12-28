<?php

namespace App\Form;

use App\Entity\Tasks;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Bundle\SecurityBundle\Security;

class TaskAgentsType extends AbstractType
{
    private Security $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $this->security->getUser();
        $username = $user && method_exists($user, 'getUserIdentifier')
            ? $user->getUserIdentifier()
            : '';

        $builder
            ->add('agent1', TextType::class, [
                'label' => 'Agent 1',
                'data' => $username,
                'disabled' => true,
                'mapped' => false, // IMPORTANT : évite l'écrasement automatique
                'required' => false,
            ])
            ->add('agent2', TextType::class, [
                'label' => 'Agent 2',
                'required' => false,
            ])
            ->add('agent3', TextType::class, [
                'label' => 'Agent 3',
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
