<?php

namespace App\Form;

use App\Entity\Utilisateur;  // L'entité que le formulaire remplit
use Symfony\Component\Form\AbstractType; // La classe dont on hérite
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface; // L'objet qui reçoit les ->add()
use Symfony\Component\OptionsResolver\OptionsResolver; // Pour régler data_class

class InscriptionType extends AbstractType
{
    //Liste des champs : 1er = nom de la propriété dans l'utilisateur
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, ['label' => 'Prénom'])
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('telephone', TelType::class, ['label' => 'Téléphone'])
            ->add('email', EmailType::class, ['label' => 'Adresse e-mail'])
            ->add('adresse', TextType::class, ['label' => 'Adresse'])
            ->add('codePostal', TextType::class, ['label' => 'Code postal'])
            ->add('ville', TextType::class, ['label' => 'Ville'])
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
