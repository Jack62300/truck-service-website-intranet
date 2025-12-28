<?php

namespace App\Form;

use App\Entity\TaskRun;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TaskRunAgentsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('agent1', TextType::class, ['required' => false, 'label' => 'Agent 1'])
            ->add('agent2', TextType::class, ['required' => false, 'label' => 'Agent 2'])
            ->add('agent3', TextType::class, ['required' => false, 'label' => 'Agent 3']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => TaskRun::class]);
    }
}
