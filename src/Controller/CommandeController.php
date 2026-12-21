<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Menu;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Commande;
use App\Form\CommandeType;
use Symfony\Component\HttpFoundation\Request; // La requête HTTP (ce qu'envoie le nav)
use App\Repository\HoraireRepository;
use Symfony\Component\Form\FormError; // erreur custom
use App\Service\CalculPrixMenu;
use App\Service\CalculLivraison;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface; // toutes les erreurs du client HTTP (geocodage en panne etc... )
use Psr\Log\LoggerInterface; // le logger de symfony (écrit dans var/log/dev.log en local)





final class CommandeController extends AbstractController
{
    // id du menu obligatoire dans l'url (symfo le lit et le lie à l'entité, 404 s'il ne trouve pas )
    // doc : https://symfony.com/doc/7.4/doctrine.html#automatically-fetching-objects-entityvalueresolver
    #[Route('/menus/{id}/commander', name: 'app_commande', methods: ['GET', 'POST'])] // Get affiche le form, Post recupère ce qui a été tapé

    // route accessible aux personnes connectées uniquement
    // doc : https://symfony.com/doc/7.4/security.html#securing-controllers-and-other-code
    #[IsGranted('IS_AUTHENTICATED')]
    public function index(Menu $menu, Request $request, HoraireRepository $horaireRepository, CalculPrixMenu $calculPrixMenu): Response
    {

        $commande = new Commande();
        $commande->setMenu($menu); // le menu de l'adresse (/menus/{id}/commander) -> le form va le lire pour le pré selectionner
        $form = $this->createForm(CommandeType::class, $commande);
        $form->handleRequest($request); // en POST : lit ce qui est envoyé et appelle les setters (setLivraison ...)
        if ($form->isSubmitted() && $form->isValid()) {
            //horaires
            $jours = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];
            $jourChoisi = $jours[$commande->getDatePrestation()->format('N')]; // me donne le numero du jour de la semaine
            $horaireJourChoisi = $horaireRepository->findOneBy(['jour' => $jourChoisi]);

            if ($horaireJourChoisi->getHeureOuverture() === null) { // lundi = null en bdd
                $form->get('datePrestation')->addError(new FormError('Nous ne livrons pas le ' . $jourChoisi));
            } else {

                $heureChoisie = $commande->getHeureLivraison()->format('H:i');
                $ouverture = $horaireJourChoisi->getHeureOuverture()->format('H:i');
                $fermeture = $horaireJourChoisi->getHeureFermeture()->format('H:i');
                if ($heureChoisie < $ouverture || $heureChoisie > $fermeture) {
                    $form->get('heureLivraison')->addError(new FormError('Le ' . $jourChoisi . ' nous livrons entre ' . $ouverture . ' et ' . $fermeture));
                }
            }
            // min pers choisi
            $nbPersonnesMinRequis = $commande->getMenu()->getNbPersonneMinimum();
            if ($commande->getNbPersonnes() < $nbPersonnesMinRequis) {
                $form->get('nbPersonnes')->addError(new FormError('Ce menu peut être commandé pour ' . $nbPersonnesMinRequis . ' personnes minimum.'));
            }

            if ($form->isValid()) {
            }
        }
        return $this->render('commande/index.html.twig', [
            'menu' => $menu,
            'form' => $form
        ]);
    }

    // Morceau de HTML du prix, demandé par le JS de la page de commande (fetch)
    // Route à part : la page affiche le formulaire, ce morceau n'affiche que le prix
    #[Route('/menus/{id}/commander/prix', name: 'app_commande_prix', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function prix(Menu $menu, Request $request, CalculPrixMenu $calculPrixMenu, CalculLivraison $calculLivraison, LoggerInterface $logger): Response
    {

        // ?nbPersonnes=13 dans l'adresse ; si vide ou pas un entier -> null (au lieu d'une erreur 400 (bad request)) -> 0
        // filter() : vendor/symfony/http-foundation/InputBag.php ; FILTER_NULL_ON_FAILURE = renvoyer null si la valeur n'est pas valide
        // remplacé getInt() par filter() : Pourquoi ? pour la fonction connect et calculer() dans prix_commande_controller.js. pas de nbPersonne sélectionné = erreur 
        $nbPersonnesChoisi = $request->query->filter('nbPersonnes', 0, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? 0;

        // TABLEAU : prixSansReduc, reduc, prixMenuFinal (en cts)
        $prixMenuChoisi = null; // null = pas de prix
        if ($nbPersonnesChoisi >= $menu->getNbPersonneMinimum()) {
            $prixMenuChoisi = $calculPrixMenu->calculer($menu, $nbPersonnesChoisi);
        }

        // Adresse de livraison : 3 morceaux dans l'URL (?adresse=... &codePostal=... &ville=)
        // getString() -> cast en string, '' si absent ; (utile dans le cas d'un null) ; get() fonctionne aussi mais renvoie null si param absent et trim(null) est déprécié depuis PHP 8.1
        // getString() : vendor/symfony/http-foundation/InputBag.php
        $adresse = trim($request->query->getString('adresse'));
        $codePostal = trim($request->query->getString('codePostal'));
        $ville = trim($request->query->getString('ville'));

        // morceau vide -> pas d'adresse -> pas d'appel à l'IGN inutile
        // code postal : mauvais format -> pas d'appel non plus

        $adresseComplete = null;
        $codePostalInvalide = false;
        if ($adresse !== '' && $codePostal !== '' && $ville !== '') {
            // pareil que dans CommandType Assert\Regex) : 5 chiffres
            // preg_match renvoie 1 si ok, 0 sinon
            if (preg_match('/^\d{5}$/', $codePostal) === 1) {
                $adresseComplete = $adresse . ' ' . $codePostal . ' ' . $ville;
            } else {
                $codePostalInvalide = true;
            }
        }

        // calcul de l'IGN seulement si l'adresse !== null
        // getGeoInfos() renvoie le 1er res entier, ou null si l'IGN ne trouve rien
        $geoInfos = null; // null = pas d'appel
        $prixLivraison = null; // float en euros, null pas calculé
        $erreurGeocodage = false;
        if ($adresseComplete !== null) {
            try {
                $geoInfos = $calculLivraison->getGeoInfos($adresseComplete);
                if ($geoInfos !== null) {
                    $prixLivraison = $calculLivraison->calculerPrixLivraison($geoInfos);
                }
                // IGN en panne, code d'erreur(maintenance), réponse illisible(ex: toArray reçoit une page html)
                // doc : https://symfony.com/doc/7.4/http_client.html#handling-exceptions 

            } catch (ExceptionInterface $e) {
                $erreurGeocodage = true;
                // trace pour moi, sans données perso de l'utilisateur : $e->getMessage() contient l'url = bad
                // $e::class = seulement le type de l'erreur (ex: TransportException)
                // doc : https://symfony.com/doc/7.4/logging.html#logging-a-message

                $logger->error('Calcul de livraison : Appel IGN impossible (' . $e::class . ')');
            }
        }


        // pas de base.html.twig : seulement le morceau (comme menu/_cartes.html.twig)
        return $this->render('commande/_prix.html.twig', [
            'menu' => $menu,
            'nbPersonnes' => $nbPersonnesChoisi,
            'prixMenuChoisi' => $prixMenuChoisi,
            'adresseComplete' => $adresseComplete,
            'geoInfos' => $geoInfos,
            'codePostalInvalide' => $codePostalInvalide,
            'prixLivraison' => $prixLivraison,
            'erreurGeocodage' => $erreurGeocodage

        ]);
    }
}
