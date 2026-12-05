<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\PasswordType; // champ masqué
use Symfony\Component\Form\Extension\Core\Type\RepeatedType; // deux champs comparés
use Symfony\Component\Validator\Constraints as Assert; // règles de validation




class NouveauMotDePasseFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('plainPassword', RepeatedType::class, [ // met le champ deux fois de suite à l'écran
                'type' => PasswordType::class,
                'options' => ['attr' => ['autocomplete' => 'new-password']], // pour les deux champs
                'first_options' => ['label' => 'Mot de passe'],
                'second_options' => ['label' => 'Confirmer le mot de passe'],
                'invalid_message' => 'Les mots de passe ne correspondent pas',
                // mêmes règles que l'inscription
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 10, max: 4096),
                    new Assert\Regex('/[A-Z]/', message: 'Le mot de passe doit contenir au moins une majuscule.'),
                    new Assert\Regex('/[a-z]/', message: 'Le mot de passe doit contenir au moins une minuscule.'),
                    new Assert\Regex('/\d/', message: 'Le mot de passe doit contenir au moins un chiffre.'),
                    new Assert\Regex('/[^a-zA-Z0-9]/', message: 'Le mot de passe doit contenir au moins un caractère spécial.'), // [^...] = sauf
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Configure your form options here
        ]);
    }
}
