<?php

namespace App\Form;

use App\Entity\FireControl;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormError;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FireControlType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', ChoiceType::class, [
                'label' => 'État',
                'choices' => FireControl::getStatusChoices(),
                'expanded' => true,
                'attr' => ['class' => 'status-radio-group'],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Commentaire',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Observations, anomalies constatées...',
                ],
                'help' => 'Obligatoire en cas d\'anomalie ou d\'équipement hors service.',
            ])
        ;

        // Validation: commentaire obligatoire si anomalie ou HS
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) {
            $data = $event->getData();
            $form = $event->getForm();

            if ($data instanceof FireControl) {
                $status = $data->getStatus();
                $comment = $data->getComment();

                if (in_array($status, [FireControl::STATUS_ANOMALY, FireControl::STATUS_OUT_OF_SERVICE], true)) {
                    if (empty(trim($comment ?? ''))) {
                        $form->get('comment')->addError(new FormError('Le commentaire est obligatoire en cas d\'anomalie ou d\'équipement hors service.'));
                    }
                }
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FireControl::class,
        ]);
    }
}
