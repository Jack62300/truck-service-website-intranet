<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;

class StartTaskType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('startReason', TextareaType::class, [
            'label' => 'Raison (obligatoire si démarrage anticipé ou en retard)',
            'required' => false,
            'attr' => ['rows' => 3],
        ]);
    }
}
