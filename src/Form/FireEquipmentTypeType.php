<?php

namespace App\Form;

use App\Entity\FireEquipmentType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FireEquipmentTypeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'attr' => ['placeholder' => 'Ex: Extincteur, RIA, SSI, DM...'],
            ])
            ->add('code', TextType::class, [
                'label' => 'Code (abréviation)',
                'required' => false,
                'attr' => ['placeholder' => 'Ex: EXT, RIA, SSI...'],
            ])
            ->add('icon', ChoiceType::class, [
                'label' => 'Icône',
                'required' => false,
                'placeholder' => 'Sélectionner une icône',
                'choices' => [
                    'Extincteur' => 'fas fa-fire-extinguisher',
                    'Feu / Flamme' => 'fas fa-fire',
                    'Flamme' => 'fas fa-fire-flame-curved',
                    'RIA / Tuyau' => 'fas fa-faucet',
                    'Eau / Goutte' => 'fas fa-tint',
                    'Alarme / Cloche' => 'fas fa-bell',
                    'Sirène' => 'fas fa-bullhorn',
                    'Bouton d\'alerte' => 'fas fa-hand-point-up',
                    'Signal lumineux' => 'fas fa-lightbulb',
                    'Panneau sortie' => 'fas fa-door-open',
                    'Issue de secours' => 'fas fa-running',
                    'Évacuation' => 'fas fa-person-running',
                    'Point de rassemblement' => 'fas fa-users',
                    'Trousse de secours' => 'fas fa-first-aid',
                    'Croix médicale' => 'fas fa-plus-square',
                    'Kit médical' => 'fas fa-briefcase-medical',
                    'Défibrillateur' => 'fas fa-heartbeat',
                    'Bouche incendie' => 'fas fa-fire-hydrant',
                    'Détecteur fumée' => 'fas fa-smoking-ban',
                    'Ventilation' => 'fas fa-fan',
                    'Électricité' => 'fas fa-bolt',
                    'Interrupteur' => 'fas fa-toggle-on',
                    'Vanne / Robinet' => 'fas fa-valve',
                    'Porte coupe-feu' => 'fas fa-door-closed',
                    'Clé / Accès' => 'fas fa-key',
                    'Cadenas' => 'fas fa-lock',
                    'Caméra' => 'fas fa-video',
                    'Téléphone urgence' => 'fas fa-phone-alt',
                    'Radio' => 'fas fa-walkie-talkie',
                    'Plan d\'évacuation' => 'fas fa-map',
                    'Signalisation' => 'fas fa-sign',
                    'Triangle danger' => 'fas fa-exclamation-triangle',
                    'Cercle info' => 'fas fa-info-circle',
                    'Bouclier' => 'fas fa-shield-alt',
                    'Casque pompier' => 'fas fa-hard-hat',
                    'Masque' => 'fas fa-head-side-mask',
                    'Gants' => 'fas fa-mitten',
                    'Échelle' => 'fas fa-stairs',
                    'Bâtiment' => 'fas fa-building',
                    'Entrepôt' => 'fas fa-warehouse',
                ],
            ])
            ->add('color', ColorType::class, [
                'label' => 'Couleur',
                'required' => false,
                'attr' => ['class' => 'color-picker'],
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Actif',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FireEquipmentType::class,
        ]);
    }
}
