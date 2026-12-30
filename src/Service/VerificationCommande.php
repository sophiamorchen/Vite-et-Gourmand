<?php

namespace App\Service;

use App\Entity\Commande;
use App\Repository\HoraireRepository;
use Symfony\Component\Form\FormError; // erreur custom
use Symfony\Component\Form\FormInterface; // type du formulaire reçu

// Règles communes à "commander" et "modifier"
class VerificationCommande
{
    // service a besoin de lire les horaires : repo reçu dans le constructeur
    public function __construct(
        private HoraireRepository $horaireRepository,
    ) {}

    // fonction ne renvoie rien, ajoute juste les erreurs sous les champs
    public function verifierHoraireEtNbPersonnes(FormInterface $form, Commande $commande): void
    {
        // horaires
        $jours =  [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];
        $jourChoisi = $jours[$commande->getDatePrestation()->format('N')]; // N = numéro du jour
        $horaireJourChoisi = $this->horaireRepository->findOneBy(['jour' => $jourChoisi]);

        if ($horaireJourChoisi->getHeureOuverture() === null) { // null en base = fermé
            $form->get('datePrestation')->addError(new FormError('Le ' . $jourChoisi . ' nos casseroles font la grasse matinée, choisissez un autre jour'));
        } else {
            $heureChoisie = $commande->getHeureLivraison()->format('H:i');
            $ouverture = $horaireJourChoisi->getHeureOuverture()->format('H:i');
            $fermeture = $horaireJourChoisi->getHeureFermeture()->format('H:i');
            if ($heureChoisie < $ouverture || $heureChoisie > $fermeture) {
                $form->get('heureLivraison')->addError(new FormError('Le ' . $jourChoisi . ' nos livreurs roulent seulement entre ' . $ouverture . ' et ' . $fermeture));
            }
        }

        // nb personnes
        $nbPersonnesMinRequis = $commande->getMenu()->getNbPersonneMinimum();
        if ($commande->getNbPersonnes() < $nbPersonnesMinRequis) {
            $form->get('nbPersonnes')->addError(new FormError('Invitez les voisins ! Ce menu se commande à partir de ' . $nbPersonnesMinRequis . ' personnes minimum.'));
        }
    }
}
