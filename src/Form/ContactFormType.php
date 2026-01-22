<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class ContactFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'faq.contact.name',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'faq.contact.name_placeholder',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'faq.contact.name_required']),
                    new Length(['min' => 2, 'max' => 100]),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'faq.contact.email',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'faq.contact.email_placeholder',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'faq.contact.email_required']),
                    new Email(['message' => 'faq.contact.email_invalid']),
                ],
            ])
            ->add('category', ChoiceType::class, [
                'label' => 'faq.contact.category',
                'attr' => [
                    'class' => 'form-select',
                ],
                'choices' => [
                    'faq.contact.categories.bug' => 'bug',
                    'faq.contact.categories.feature' => 'feature',
                    'faq.contact.categories.question' => 'question',
                    'faq.contact.categories.other' => 'other',
                ],
                'choice_translation_domain' => 'messages',
                'constraints' => [
                    new NotBlank(['message' => 'faq.contact.category_required']),
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'faq.contact.message',
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 6,
                    'placeholder' => 'faq.contact.message_placeholder',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'faq.contact.message_required']),
                    new Length(['min' => 20, 'max' => 2000]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'translation_domain' => 'messages',
        ]);
    }
}
