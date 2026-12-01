<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils; // Lit l'erreur et l'email de la dernière tentative

final class ConnexionController extends AbstractController
{
    // GET = afficher la page ; POST = envoi du formulaire (traité par Symfony, pas par ce controller)
    // au 'clic' ("_username" et "_password" du form) tout se passe dans security.yaml (providers, user_checker, form_login) => Symfony intercepte l'envoi, avant ce contrôleur
    #[Route('/connexion', name: 'app_connexion', methods: ['GET', 'POST'])]
    public function index(AuthenticationUtils $authenticationUtils): Response
    {
        $error = $authenticationUtils->getLastAuthenticationError(); // erreur de la dernière tentative (null si aucune)
        $lastUsername = $authenticationUtils->getLastUsername(); // dernier email tapé ('' si aucun)
        return $this->render('connexion/index.html.twig', [
            'last_username' => $lastUsername, // pour remplir à nouveau le champ email
            'error' => $error, // pour afficher le message d'erreur
        ]);
    }
}
