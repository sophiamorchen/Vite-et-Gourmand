<?php

namespace App\Form;

use App\Entity\Commande; // Entité que le form remplit
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface; // $builder qui reçoit les ->add()
use Symfony\Component\OptionsResolver\OptionsResolver; // // Pour régler data_class ("qui" reçoit les données, ici Commande)
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Assert; // les règles

// différent de CommandeType : pas de champ menu car lui on ne peut pas le modifier (règle ECF)
class ModifierCommandeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // null en second arg ? => car symfony devine le type. Le form est relié à Commande par data_class, donc symfo regarde comment la props et déclarée dans l'entité
        $builder
            ->add('adresseLivraison', null, [
                'label' => 'Adresse de livraison',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ],
            ])
            ->add('villeLivraison', null, [
                'label' => 'Ville',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ],
            ])
            ->add('codePostal', TextType::class, [
                'mapped' => false, // pas de props code postal dans Commande
                'required' => false, // accepte un champ vide
                'label' => 'Code Postal (à remplir si vous changez l\'adresse ou la ville)',
                'constraints' => [
                    new Assert\Regex('/^\d{5}$/', message: 'Le code postal doit contenir 5 chiffres'),
                ],
            ])
            // widget(par défaut, pas necéssaire mais je le met quand meme) -> single_text : affiche un seul champ de saisie(date : un seul champ pour le jour+mois+année et/ou heure: un seul champ pour heure+minute)
            ->add('datePrestation', null, [
                'widget' => 'single_text',
                'label' => 'Date de la prestation',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\GreaterThanOrEqual(
                        'today +7 days',
                        message: 'La prestation doit avoir lieu dans au moins 7 jours'
                    ),
                ],
            ])
            ->add('heureLivraison', null, [
                'widget' => 'single_text',
                'label' => 'Heure de livraison souhaitée',
                'constraints' => [
                    new Assert\NotBlank(),
                ],
            ])
            ->add('nbPersonnes', null, [
                'label' => 'Nombre de personnes',
                'constraints' => [
                    new Assert\NotBlank(),
                ],
            ])
        ;
    }

    // ce fomr remplit un objet Commande
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Commande::class,
        ]);
    }
}
