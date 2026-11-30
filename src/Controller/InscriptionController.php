<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\InscriptionType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; // Le service qui hache


final class InscriptionController extends AbstractController
{
    // GET = afficher le formulaire ; POST = recevoir ce qui a été tapé
    #[Route('/inscription', name: 'app_inscription', methods: ['GET', 'POST'])]
    public function index(Request $request, UserPasswordHasherInterface $passwordHasher): Response
    {
        $utilisateur = new Utilisateur(); // 1. objet vide
        $form = $this->createForm(InscriptionType::class, $utilisateur); // 2. formulaire relié à l'objet
        $form->handleRequest($request); // 3. en POST : lit les données envoyées et appelle les setters des champs reliés à l'utilisateur

        if ($form->isSubmitted() && $form->isValid()) { // 4. envoyé ET règles respectées
            // 5. mot de passe tapé (champ non relié) : on le prend dans le formulaire
            $motDePasseEnClair = $form->get('plainPassword')->getData();
            // 6. On le hache (bcrypt, réglé dans sécurity.yaml) et on range le hash dans l'utilisateur
            $utilisateur->setMotDePasse($passwordHasher->hashPassword($utilisateur, $motDePasseEnClair));
            // A venir : rôle "utilisateur", enregistrement, mail de bienvenue;
        }

        return $this->render('inscription/index.html.twig', [
            'form' => $form, // le formulaire envoyé à Twig
        ]);
    }
}
