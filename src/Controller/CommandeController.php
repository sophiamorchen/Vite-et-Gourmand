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




final class CommandeController extends AbstractController
{
    // id du menu obligatoire dans l'url (symfo le lit et le lie à l'entité, 404 s'il ne trouve pas )
    // doc : https://symfony.com/doc/7.4/doctrine.html#automatically-fetching-objects-entityvalueresolver
    #[Route('/menus/{id}/commander', name: 'app_commande', methods: ['GET', 'POST'])] // Get affiche le form, Post recupère ce qui a été tapé

    // route accessible aux personnes connectées uniquement
    // doc : https://symfony.com/doc/7.4/security.html#securing-controllers-and-other-code
    #[IsGranted('IS_AUTHENTICATED')]
    public function index(Menu $menu, Request $request, HoraireRepository $horaireRepository): Response
    {

        $commande = new Commande();
        $commande->setMenu($menu); // le menu de l'adresse (/menus/{id}/commander) -> le form va le lire pour le pré selectionner
        $form = $this->createForm(CommandeType::class, $commande);
        $form->handleRequest($request); // en POST : lit ce qui est envoyé et appelle les setters (setLivraison ...)
        if ($form->isSubmitted() && $form->isValid()) {
            //horaires
            $jours = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];
            $jour = $jours[$commande->getDatePrestation()->format('N')]; // me donne le numero du jour de la semaine
            $horaireJourChoisi = $horaireRepository->findOneBy(['jour' => $jour]);

            if ($horaireJourChoisi->getHeureOuverture() === null) { // lundi = null en bdd
                $form->get('datePrestation')->addError(new FormError('Nous ne livrons pas le ' . $jour));
            } else {
                $heure = $commande->getHeureLivraison()->format('H:i');
                $ouverture = $horaireJourChoisi->getHeureOuverture()->format('H:i');
                $fermeture = $horaireJourChoisi->getHeureFermeture()->format('H:i');
                if ($heure < $ouverture || $heure > $fermeture) {
                    $form->get('heureLivraison')->addError(new FormError('Le ' . $jour . ' nous livrons entre ' . $ouverture . ' et ' . $fermeture));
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
}
