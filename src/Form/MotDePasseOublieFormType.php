<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Validator\Constraints as Assert;

class MotDePasseOublieFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr' => ['autocomplete' => 'email'], // RGAA : le navigateur peut proposer l'adresse

                // Pas de data_class (dans setDefaults) : donc les règles de l'entité Utilisateur ne sont pas lues, on reprend donc les mêmes que celles écrites dans l'entité.
                // data_class = « quel objet ce formulaire remplit ». Ici, on ne remplit rien : on lit un email.
                // Avec Utilisateur, la règle UniqueEntity refuserait justement les emails qui existent.
                // Elle montrerait aussi qui a un compte, ce que le mot de passe oublié doit cacher.
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Email(),
                    new Assert\Length(max: 255),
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
