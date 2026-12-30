<?php

namespace App\Form;

use App\Entity\Avis;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Validator\Constraints as Assert;

class AvisType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('description', TextareaType::class, [
                'label' => 'Votre avis',
                'constraints' => [
                    new Assert\NotBlank(message: 'Prenez votre plus belle plume.'),
                    new Assert\Length(max: 1000, maxMessage: 'Votre commentaire ne peut malheureusement pas dépasser 1000 caractères.')
                ]
            ])
            ->add('note', ChoiceType::class, [
                'label' => 'Votre note',
                'placeholder' => 'Choisissez une note',
                'choices' => [
                    '1' => 1,
                    '2' => 2,
                    '3' => 3,
                    '4' => 4,
                    '5 - Super' => 5,
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'Choisissez une note entre 1 et 5'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Avis::class,
        ]);
    }
}
