<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\CommandeRepository;

final class EspaceUtilisateurController extends AbstractController
{
    #[Route('/mon-compte', name: 'app_mon_compte', methods: ['GET'])]
    public function compte(): Response
    {
        // rien à envoyer, le template lit la personne connectée avec la session / app.user
        return $this->render('espace_utilisateur/compte.html.twig');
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
}
