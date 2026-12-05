<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Form\MotDePasseOublieFormType;
use App\Repository\UtilisateurRepository;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface; // service du bundle : création + vérification des jetons
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface; // toutes les exceptions du bundle (pas TooManyPasswordRequestsException (par exemple) qui donnerait trop de détails)
use Symfony\Component\Routing\Generator\UrlGeneratorInterface; // pour ABSOLUTE_URL
use Symfony\Component\Mailer\MailerInterface; // service qui envoie les mails
use Symfony\Component\Mime\Email; // la classe d'un email
use Psr\Log\LoggerInterface; // service qui écrit dans le journal (log)
use Symfony\Component\Mailer\Exception\TransportExceptionInterface; // type d'exception lancé par send() quand l'envoi échoue
use SymfonyCasts\Bundle\ResetPassword\Controller\ResetPasswordControllerTrait; // méthodes du bundle pour ranger le token en session
use App\Form\NouveauMotDePasseFormType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; // le service qui hashe
use Doctrine\ORM\EntityManagerInterface; // pour flush


final class MotDePasseOublieController extends AbstractController
{
    // Trait du bundle : storeTokenInSession(), getTokenFromSession()
    use ResetPasswordControllerTrait;
    #[Route('/mot-de-passe-oublie', name: 'app_mot_de_passe_oublie', methods: ['GET', 'POST'])] // get - post : afficher - envoyer
    public function demande(Request $request, UtilisateurRepository $utilisateurRepository, ResetPasswordHelperInterface $resetPasswordHelper, MailerInterface $mailer, LoggerInterface $logger): Response
    {
        // pas de 2eme paramètre ici : le form ne remplit aucun objet (pas de data_class)
        $form = $this->createForm(MotDePasseOublieFormType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            // Pas d'objet : on lit la valeur directement dans le champ
            $email = $form->get('email')->getData();
            $utilisateur = $utilisateurRepository->findOneBy(['email' => $email]);
            if ($utilisateur !== null && $utilisateur->isActif()) {
                try {
                    //enregistre une demande dans reset_password_request et renvoie le jeton du lien
                    $resetToken = $resetPasswordHelper->generateResetToken($utilisateur);
                    // Lien ABSOLU (adresse complete du site) 
                    $lien = $this->generateUrl('app_nouveau_mot_de_passe', [
                        'token' => $resetToken->getToken(), // remplit {token} dans l'URL
                    ], UrlGeneratorInterface::ABSOLUTE_URL);

                    // $message (et pas $email : $email contient déjà l'adresse tapée)
                    $message = (new Email())
                        ->to($utilisateur->getEmail())
                        ->subject('Choisir un nouveau mot de passe')
                        ->text("Bonjour,\n\n"
                            . "Vous avez demandé à changer votre mot de passe Vite & Gourmand.\n"
                            . "Cliquez sur ce lien pour en choisir un nouveau (valable 1 heure) :\n"
                            . $lien . "\n\n"
                            . "Si vous n'avez rien demandé, ignorez ce message : votre mot de passe ne change pas.\n\n"
                            . "Julie et José\n"
                            . "Vite & Gourmand, traiteur à Bordeaux");
                    try {
                        $mailer->send($message);
                    } catch (TransportExceptionInterface $e) {
                        // pas de page d'erreur : elle expliciterait que le compte existe
                        $logger->error('Échec envoi mail mot de passe oublié utilisateur {id} : {erreur}', [
                            'id' => $utilisateur->getId(),
                            'erreur' => $e->getMessage(),
                        ]);
                    }
                } catch (ResetPasswordExceptionInterface $e) {
                }
            }
            $this->addFlash('success', 'Si un compte correspond à cette adresse, vous recevrez un lien de réinitialisation');
            return $this->redirectToRoute('app_connexion', [], Response::HTTP_SEE_OTHER);
        }
        return $this->render('mot_de_passe_oublie/index.html.twig', [
            'form' => $form, // le template l'appelle "form"
        ]);
    }

    // page ouverte depuis le lien du mail : {token} = le jeton crée par generateResetToken
    // GET = afficher le form ; POST = recevoir le nouveau mot de passe
    #[Route('/mot-de-passe-oublie/nouveau/{token}', name: 'app_nouveau_mot_de_passe', methods: ['GET', 'POST'])]
    public function nouveauMotDePasse(Request $request, ResetPasswordHelperInterface $resetPasswordHelper, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $em, ?string $token = null): Response
    {
        // 1. arrivée depuis le mail : jeton dans l'URL -> on le range en session,
        // puis on recharge la page SANS jeton dans l'URL (précaution du maker : fuite de l'URL)
        if ($token !== null) {
            $this->storeTokenInSession($token);
            return $this->redirectToRoute('app_nouveau_mot_de_passe', [], Response::HTTP_SEE_OTHER);
        }

        // 2. demande suivante : on relit le jeton dans la session
        $token = $this->getTokenFromSession();

        // 3. Pas de jeton du tout (page ouverte directement) : comme un lien refusé 
        if ($token == null) {
            $this->addFlash('warning', "Ce lien n'est pas valide ou a expiré. Faites une nouvelle demande");
            return $this->redirectToRoute('app_mot_de_passe_oublie', [], Response::HTTP_SEE_OTHER);
        }
        try {
            // Le bundle vérifie : selector trouvé, empreinte identique, pas expiré -> renvoie l'utilisateur
            $utilisateur = $resetPasswordHelper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface $e) {

            $this->addFlash("warning", "Ce lien n'est pas valide ou a expiré. Faites une nouvelle demande");
            return $this->redirectToRoute('app_mot_de_passe_oublie', [], Response::HTTP_SEE_OTHER);
        }
        // Jeton valide : on affiche le formulaire du nouveau mot de passe
        $form = $this->createForm(NouveauMotDePasseFormType::class);
        $form->handleRequest($request); // en POST : lit les deux champs et les compare

        if ($form->isSubmitted() && $form->isValid()) { // envoyé, 2 champs identiques, règles respectées
            //pas d'objet : on lit la valeur dans le champ (RepeatedType donne UNE seule valeur)

            // 1. Usage unique : supprime la ligne de la table en bdd (requête DELETE immédiate, sans flush)
            $resetPasswordHelper->removeResetRequest($token);

            // 2. Hachage dans le contrôleur 
            $nouveauMotDePasse = $form->get('plainPassword')->getData();
            $utilisateur->setMotDePasse($passwordHasher->hashPassword($utilisateur, $nouveauMotDePasse));

            // 3. pas de persist() : l'utilisateur a été lu par Doctrine, il est déjà surveillé
            $em->flush(); // envoie l'UPDATE

            // 4. retire le jeton de la session (méthode du trait)
            $this->cleanSessionAfterReset();

            $this->addFlash('success', 'Mot de passe modifié avec succès');
            return $this->redirectToRoute('app_connexion', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('mot_de_passe_oublie/nouveau.html.twig', [
            'form' => $form, // si erreurs : réaffiché avec les messages 
        ]);
    }
}
