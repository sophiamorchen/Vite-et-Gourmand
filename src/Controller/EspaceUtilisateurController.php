<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\CommandeRepository;

final class EspaceUtilisateurController extends AbstractController
{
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
}
