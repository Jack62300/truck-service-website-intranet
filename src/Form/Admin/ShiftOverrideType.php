<?php

namespace App\Form\Admin;

use App\Entity\ShiftOverride;
use App\Entity\Tasks;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ShiftOverrideType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('overrideDate', DateType::class, ['widget' => 'single_text', 'label' => 'Jour'])
            ->add('shift', ChoiceType::class, [
                'label' => 'Poste',
                'choices' => ['Jour' => Task::SHIFT_DAY, 'Nuit' => Task::SHIFT_NIGHT],
            ])
            ->add('delayHours', IntegerType::class, [
                'label' => 'Décalage (heures)',
                'help' => 'Ex: 1, 2, 3. Mettre 0 pour annuler.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ShiftOverride::class]);
    }
}
