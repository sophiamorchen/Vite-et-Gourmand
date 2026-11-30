<?php

namespace App\Form;

use App\Entity\Utilisateur;  // L'entité que le formulaire remplit
use Symfony\Component\Form\AbstractType; // La classe dont on hérite
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface; // L'objet qui reçoit les ->add()
use Symfony\Component\OptionsResolver\OptionsResolver; // Pour régler data_class
use Symfony\Component\Validator\Constraints as Assert; // mêmes règles que dans l'entité

class InscriptionType extends AbstractType
{
    //Liste des champs : 1er = nom de la propriété dans l'utilisateur
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ],
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ],
            ])
            ->add('telephone', TelType::class, [
                'label' => 'Téléphone GSM',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Regex('/^0[67]\d{8}$/', message: 'Le numéro doit commencer par 06 ou 07 et contenir 10 chiffres sans espaces'),
                ],
            ])
            // Aucune règle ici :  elles doivent être valables pour tous les comptes, donc elles sont dans l'entité
            ->add('email', EmailType::class, ['label' => 'Adresse e-mail'])
            ->add('adresse', TextType::class, [
                'label' => 'Adresse',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ],
            ])
            ->add('codePostal', TextType::class, [
                'label' => 'Code postal',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Regex('/^\d{5}$/', message: 'Le code postal doit contenir 5 chiffres'),
                ],
            ])
            ->add('ville', TextType::class, [
                'label' => 'Ville',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ],
            ])
        ;
    }

    // Relie le formulaire à l'entité Utilisateur
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class,
        ]);
    }
}
