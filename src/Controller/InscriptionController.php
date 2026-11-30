<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\InscriptionType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; // Le service qui hache
use App\Repository\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;


final class InscriptionController extends AbstractController
{
    // GET = afficher le formulaire ; POST = recevoir ce qui a été tapé
    // paramètres-objets ajoutés : Symfony les fournit (autowiring)
    #[Route('/inscription', name: 'app_inscription', methods: ['GET', 'POST'])]
    public function index(Request $request, UserPasswordHasherInterface $passwordHasher, RoleRepository $roleRepository, EntityManagerInterface $entityManager): Response
    {
        $utilisateur = new Utilisateur(); // 1. objet vide
        $form = $this->createForm(InscriptionType::class, $utilisateur); // 2. formulaire relié à l'objet
        $form->handleRequest($request); // 3. en POST : lit les données envoyées et appelle les setters des champs reliés à l'utilisateur

        if ($form->isSubmitted() && $form->isValid()) { // 4. envoyé ET règles respectées
            // 5. mot de passe tapé (champ non relié) : on le prend dans le formulaire
            $motDePasseEnClair = $form->get('plainPassword')->getData();
            // 6. On le hache (bcrypt, réglé dans sécurity.yaml) et on range le hash dans l'utilisateur
            $utilisateur->setMotDePasse($passwordHasher->hashPassword($utilisateur, $motDePasseEnClair));
            $role = $roleRepository->findOneBy(['nom' => 'ROLE_UTILISATEUR']);
            $utilisateur->setRole($role);
            $entityManager->persist($utilisateur); // Doctrine surveille ce nouvel objet
            $entityManager->flush(); // Doctrine envoie l'insert en base (envoie les requêtes INSERT  UPDATE en base pour tous les objets surveillés) 
            // a venir :  mail de bienvenue ,message flash
            $this->addFlash('success', 'Inscription réussie.');
            // Redirection vers l'accueil, code 303 ("voir une autre page", attendu par turbo)
            return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('inscription/index.html.twig', [
            'form' => $form, // le formulaire envoyé à Twig
        ]);
    }
}
