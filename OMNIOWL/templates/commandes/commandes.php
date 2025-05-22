<?php
// src/Form/OrderType.php
namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\Entity\Order;

class OrderType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            // Infos client
            ->add('nom', TextType::class)
            ->add('prenom', TextType::class)
            ->add('telephone', TelType::class)
            ->add('adresseLivraison', TextType::class, ['required' => false])
            ->add('pointRelais', ChoiceType::class, [
                'required' => false,
                'choices' => [
                    'Point Relais 1' => 'pr1',
                    'Point Relais 2' => 'pr2',
                    'Point Relais 3' => 'pr3',
                ],
                'placeholder' => 'Sélectionner un point relais',
            ])
            ->add('disponibilites', DateType::class, [
                'widget' => 'single_text',
                'multiple' => true, // à compléter avec JS côté front
                'required' => false,
            ])
            ->add('instructionsClient', TextareaType::class, [
                'required' => false,
            ])

            // Infos colis
            ->add('typeColis', ChoiceType::class, [
                'choices' => [
                    'Taille S (clé, téléphone)' => 'S',
                    'Taille M (valise cabine)' => 'M',
                    'Taille L (4 valises cabine, guitare, télé)' => 'L',
                    'Taille XL (commode, table basse)' => 'XL',
                    'Taille XXL (armoire, moto, canapé)' => 'XXL',
                ]
            ])
            ->add('poidsColis', ChoiceType::class, [
                'choices' => [
                    '-5 kg' => '<5',
                    '5 à 30 kg' => '5-30',
                    '31 à 50 kg' => '31-50',
                    '51 à 100 kg' => '51-100',
                    '+100 kg' => '>100',
                ]
            ])

            // Infos expéditeur
            ->add('nomExpediteur', TextType::class)
            ->add('prenomExpediteur', TextType::class)
            ->add('telephoneExpediteur', TelType::class)
            ->add('adresseExpediteur', TextType::class)
            ->add('instructionsExpediteur', TextareaType::class, [
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => Order::class,
        ]);
    }
}
