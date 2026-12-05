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
use Symfony\Component\Mailer\MailerInterface; // service qui envoie les mails
use Symfony\Component\Mime\Email; // la classe d'un email
use Psr\Log\LoggerInterface; // service qui écrit dans le journal (log)
use Symfony\Component\Mailer\Exception\TransportExceptionInterface; // type d'exception lancé par send() quand l'envoi échoue


final class InscriptionController extends AbstractController
{
    // GET = afficher le formulaire ; POST = recevoir ce qui a été tapé
    // paramètres-objets ajoutés : Symfony les fournit (autowiring)
    #[Route('/inscription', name: 'app_inscription', methods: ['GET', 'POST'])]
    public function index(Request $request, UserPasswordHasherInterface $passwordHasher, RoleRepository $roleRepository, EntityManagerInterface $entityManager, MailerInterface $mailer, LoggerInterface $logger): Response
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
            $email = (new Email())
                ->to($utilisateur->getEmail())
                ->subject('Email de bienvenue')
                ->text('Bonjour ' . $utilisateur->getPrenom() . ",\n\n"
                    . "Votre compte Vite & Gourmand a bien été créé. Merci de votre confiance !\n\n"
                    . "Vous pouvez dès maintenant vous connecter avec votre adresse e-mail pour :\n"
                    . "- commander un menu pour vos repas de fête ou vos événements ;\n"
                    . "- suivre vos commandes depuis votre espace ;\n"
                    . "- donner votre avis une fois votre prestation terminée.\n\n"
                    . "Pour toute question, notre équipe reste à votre écoute via la page Contact du site.\n\n"
                    . "À très bientôt,\n"
                    . "Julie et José\n"
                    . "Vite & Gourmand, traiteur à Bordeaux");
            try {
                $mailer->send($email);
            } catch (TransportExceptionInterface $e) { // seulement si l'envoi a échoué
                // trace gardée : {id} et {erreur}
                $logger->error('Échec envoi mail de bienvenue (utilisateur {id}) : {erreur}', [
                    'id' => $utilisateur->getId(), // l'id existe déjà : flush a fait l'INSERT
                    'erreur' => $e->getMessage(), // le message d'erreur du serveur de mail
                ]);
                $this->addFlash('warning', "Nous sommes navrés, votre mail de bienvenue n'a pas pu être envoyé.");
            }

            $this->addFlash('success', 'Inscription réussie, vous pouvez maintenant vous connecter.');
            // Redirection vers la page de connexion (compte créé, utilisateur pas encore connecté)
            // 303 et pas 302 (défaut de redirectToRoute) : demandé par la doc Symfony UX Turbo après un formulaire réussi
            // https://symfony.com/bundles/ux-turbo/current/index.html (section "Form Response Code Changes")
            return $this->redirectToRoute('app_connexion', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('inscription/index.html.twig', [
            'form' => $form, // le formulaire envoyé à Twig
        ]);
    }
}
