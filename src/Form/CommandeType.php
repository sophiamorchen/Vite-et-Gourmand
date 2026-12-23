<?php

namespace App\Form;

use App\Entity\Commande;
use App\Entity\Menu;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType; // le type: "champ texte" de symfo
use Symfony\Component\Validator\Constraints as Assert;

class CommandeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // widget -> single_text : affiche un seul champ de saisie(heure et/ou date)
        $builder
            ->add('adresseLivraison', null, [
                'label' => 'Adresse de livraison',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ]
            ])
            ->add('villeLivraison', null, [
                'label' => 'Ville',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ]
            ])
            ->add('codePostal', TextType::class, [
                'mapped' => false, // pas de propriété code postal dans commande
                'label' => 'Code Postal',
                'constraints' => [
                    new Assert\NotBlank(), // CP = obligatoire
                    new Assert\Regex('/^\d{5}$/', message: 'Petit souci de recette, un code postal doit contenir ni plus ni moins de 5 chiffres')
                ],
            ])
            // si je définis des options de champ, je met NULL en 2nd arg pour le type, deviné par symfony si null
            ->add('datePrestation', null, [
                'widget' => 'single_text',
                'label' => 'Date de la prestation',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\GreaterThanOrEqual(
                        'today +7 days', // aujourd'hui a minuit + 7 jours
                        message: 'Ouh là là, vous nous avez pris de court, la prestation doit avoir lieu dans au moins 7 jours'
                    )
                ]
            ])
            ->add('heureLivraison', null, [
                'widget' => 'single_text',
                'label' => 'Heure de livraison souhaitée',
                'constraints' => [
                    new Assert\NotBlank(),
                ]
            ])
            ->add('nbPersonnes', null, [
                'label' => 'Nombre de personnes',
                'constraints' => [
                    new Assert\NotBlank(),
                ]
            ])
            ->add('menu', EntityType::class, [ // EntityType = le TYPE, c'est lui qui fait la liste de choix
                'class' => Menu::class, // = une option (dans quelle table prendre les choix ) => prends toutes les lignes de la table menu
                'label' => 'Menu choisi',
                'choice_label' => 'titre', // = une option (quel texte afficher pour chaque choix) pour chaque ligne, affiche sa propriété titre
                'constraints' => [
                    new Assert\NotBlank(),
                ]
            ])
        ;
    }

    // lien avec l'entité
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // "ce form remplit un objet Commande"
            'data_class' => Commande::class,
        ]);
    }
}
