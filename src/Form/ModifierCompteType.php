<?php

namespace App\Form;

use App\Entity\Utilisateur;  // L'entité que le formulaire remplit
use Symfony\Component\Form\AbstractType; // La classe dont on hérite
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface; // L'objet qui reçoit les ->add() (builder)
use Symfony\Component\OptionsResolver\OptionsResolver; // Pour régler data_class ("qui" reçoit les données, ici Utilisateur)
use Symfony\Component\Validator\Constraints as Assert; // pose les règles lors du remplissage d'un form spécifique, vérifiées lors d'un "isValid"

// différent d'un inscriptionType : pas les même champs, pas la même suite, pers déjà connectée
class ModifierCompteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // ici on a mis les type, au lieu de : null => symfony devine type grâce à l'entité Utilisateur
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
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail'
            ])
            ->add('telephone', TelType::class, [
                'label' => 'Téléphone GSM',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Regex('/^0[67]\d{8}$/', message: 'Le numéro doit commencer par 06 ou 07 et contenir 10 chiffres'),
                ],
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Adresse',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ],
            ])
            ->add('ville', TextType::class, [
                'label' => 'Ville',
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
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class, // "ce form remplit un objet Utilisateur"
        ]);
    }
}
