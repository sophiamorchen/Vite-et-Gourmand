<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\InscriptionType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InscriptionController extends AbstractController
{
    // GET = afficher le formulaire ; POST = recevoir ce qui a été tapé
    #[Route('/inscription', name: 'app_inscription', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $utilisateur = new Utilisateur(); // 1. objet vide
        $form = $this->createForm(InscriptionType::class, $utilisateur); // 2. formulaire relié à l'objet
        $form->handleRequest($request); // 3. en POST : range les données dans l'utilisateur

        if ($form->isSubmitted() && $form->isValid()) { // 4. envoyé ET règles respectées
            // A venir : rôle "utilisateur", mot de passe haché, enregistrement, mail de bienvenue;
        }

        return $this->render('inscription/index.html.twig', [
            'form' => $form, // le formulaire envoyé à Twig
        ]);
    }
}
