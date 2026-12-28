<?php

namespace App\Controller;

use App\Form\ModifierCompteType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\CommandeRepository;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;

final class EspaceUtilisateurController extends AbstractController
{
    #[Route('/mon-compte', name: 'app_mon_compte', methods: ['GET'])]
    public function compte(): Response
    {
        // rien à envoyer, le template lit la personne connectée avec la session / app.user
        return $this->render('espace_utilisateur/compte.html.twig');
    }

    #[Route('/mon-compte/modifier', name: 'app_modifier_compte', methods: ['GET', 'POST'])]
    public function modifier(Request $request, EntityManagerInterface $em): Response
    {
        $utilisateur = $this->getUser(); // la pers déjà conn, un objet déjà rempli
        $form = $this->createForm(ModifierCompteType::class, $utilisateur); // createForm reçoit : le form et le user : form lit les valeurs du user et les met dans les champs
        $form->handleRequest($request); // en post, met les valeurs des champs dans $utilisateur (setters)
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush(); // = UPDATE. $utilisateur deja "surveillé", pas besoin du persist. Doctrine compare les infos + écrit que ce qui a changé
            $this->addFlash('success', 'Vos informations ont bien été modifiées.');
            return $this->redirectToRoute('app_mon_compte', [], Response::HTTP_SEE_OTHER);
        }
        if ($form->isSubmitted()) { // ici le form est forcément refusé (sinon on a déja redirigé)
            $em->refresh($utilisateur); // remet dans $utilisateur les valeurs de la base, sinon un email refusé irait dans la session => cela occurerait une deconnexion
        }
        return $this->render('espace_utilisateur/modifier.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/mon-compte/commandes', name: 'app_mes_commandes', methods: ['GET'])]
    public function commandes(CommandeRepository $commandeRepository): Response
    {
        $commandes = $commandeRepository->findBy(
            ['utilisateur' => $this->getUser()],
            ['dateCommande' => 'DESC']
        );
        return $this->render('espace_utilisateur/commandes.html.twig', [
            'commandes' => $commandes
        ]);
    }

    // détail d'une commande
    #[Route('/mon-compte/commandes/{numero}', name: 'app_ma_commande', methods: ['GET'])]
    public function detail(string $numero, CommandeRepository $commandeRepository): Response
    {
        // unseul résultat, ou null
        $commande = $commandeRepository->findOneBy([
            'numero' => $numero, // vient de l'adresse
            'utilisateur' => $this->getUser() // vient de la session
        ]);

        // numero inconnu, ou de quelqu'un d'autre : meme réponse
        if ($commande === null) {
            throw $this->createNotFoundException('Commande introuvable'); // 404 custom
        }

        return $this->render('espace_utilisateur/detail.html.twig', [
            'commande' => $commande
        ]);
    }

    // En POST seulemennt (un lien GET serait préchargé par TURBO au survol)
    #[Route('/mon-compte/commandes/{numero}/annuler', name: 'app_annuler_commande', methods: ['POST'])]
    public function annuler(string $numero, Request $request, CommandeRepository $commandeRepository, EntityManagerInterface $em): Response
    {
        // 1. on a la commande de la personne connectée
        $commande = $commandeRepository->findOneBy([
            'numero' => $numero,
            'utilisateur' => $this->getUser()
        ]);
        if ($commande === null) {
            throw $this->createNotFoundException(('Commande introuvable')); // 404
        }
        // 2. vérifie que la demande vient bien de mon formulaire (jeton anti csrf identique à celui du form) ? Sinon 
        if (!$this->isCsrfTokenValid('annuler-commande', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton invalide'); // 403
        }

        // 3. commande encore "en attente" ? question à cet endroit-ci car un employé a pu accepter depuis l'ouverture de la page
        if ($commande->getStatut() !== 'en attente') {
            $this->addFlash('warning', 'Cette commande ne peut plus être annulée.');
            return $this->redirectToRoute('app_ma_commande', ['numero' => $numero], Response::HTTP_SEE_OTHER);
        }

        // 4. OK, on annule et on remet le stock à jour (commande reste existante en base -> avis, stats etc..)
        $commande->setStatut('annulée');
        $menu = $commande->getMenu();
        $menu->setStock($menu->getStock() + $commande->getNbPersonnes());
        $em->flush(); // UPDTAE de la commande ET du menu

        $this->addFlash('success', 'Votre commande a bien été annulée.');
        return $this->redirectToRoute('app_ma_commande', ['numero' => $numero], Response::HTTP_SEE_OTHER);
    }
}
