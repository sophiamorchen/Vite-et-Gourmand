<?php

namespace App\Controller;

use App\Form\ModifierCompteType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\CommandeRepository;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Form\ModifierCommandeType;
use App\Service\VerificationCommande;
use Symfony\Component\Form\FormError; // erreur custom
use App\Service\EnregistrementCommande;
use App\Service\CalculLivraison;
use Psr\Log\LoggerInterface; // écrit dans var/log/dev.log
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface; //toutes les erreurs du clientHttp (IGN en panne ....)

final class EspaceUtilisateurController extends AbstractController
{
    #[Route('/mon-compte', name: 'app_mon_compte', methods: ['GET'])]
    public function compte(): Response
    {
        // rien à envoyer, template lit la personne connectée avec la session / app.user
        return $this->render('espace_utilisateur/compte.html.twig');
    }

    #[Route('/mon-compte/modifier', name: 'app_modifier_compte', methods: ['GET', 'POST'])]
    public function modifier(Request $request, EntityManagerInterface $em): Response
    {
        $utilisateur = $this->getUser(); // pers déjà conn, objet déjà rempli
        $form = $this->createForm(ModifierCompteType::class, $utilisateur); // createForm reçoit : form = user : form lit valeurs du user et les met dans les champs
        $form->handleRequest($request); // POST, met valeurs des champs dans $utilisateur (setters)
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush(); // = UPDATE - Doctrine compare + écrit que ce qui a changé
            $this->addFlash('success', 'Vos informations ont bien été modifiées.');
            return $this->redirectToRoute('app_mon_compte', [], Response::HTTP_SEE_OTHER);
        }
        if ($form->isSubmitted()) { // form forcément refusé (sinon on a déja redirigé)
            $em->refresh($utilisateur); // remet dans $utilisateur les valeurs de la base, sinon un email refusé irait dans la session => deconnexion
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

    // En POST seulemennt (un lien GET : TURBO précharge au survol)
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

        // 3. commande encore "en attente" ? un employé a pu accepter depuis l'ouverture de la page
        if ($commande->getStatut() !== 'en attente') {
            $this->addFlash('warning', 'Cette commande ne peut plus être annulée.');
            return $this->redirectToRoute('app_ma_commande', ['numero' => $numero], Response::HTTP_SEE_OTHER);
        }

        // 4. OK, on annule et on remet le stock à jour (commande non supprimée -> avis, stats etc..)
        $commande->setStatut('annulée');
        $menu = $commande->getMenu();
        $menu->setStock($menu->getStock() + $commande->getNbPersonnes());
        $em->flush(); // UPDTAE de la commande ET du menu

        $this->addFlash('success', 'Votre commande a bien été annulée.');
        return $this->redirectToRoute('app_ma_commande', ['numero' => $numero], Response::HTTP_SEE_OTHER);
    }


    #[Route('/mon-compte/commandes/{numero}/modifier', name: 'app_modifier_commande', methods: ['GET', 'POST'])]
    public function modifierCommande(string $numero, Request $request, CommandeRepository $commandeRepository, VerificationCommande $verificationCommande, EnregistrementCommande $enregistrementCommande, CalculLivraison $calculLivraison, LoggerInterface $logger): Response
    {
        // 1. commande de la personne connectée, sinon 404
        $commande = $commandeRepository->findOneBy([
            'numero' => $numero,
            'utilisateur' => $this->getUser(),
        ]);
        if ($commande === null) {
            throw $this->createNotFoundException('Commande introuvable');
        }
        // 2. modifiable seulement si "en attente"
        if ($commande->getStatut() !== 'en attente') {
            $this->addFlash('warning', "Cette commande ne peut plus être modifiée");
            return $this->redirectToRoute('app_ma_commande', ['numero' => $numero], Response::HTTP_SEE_OTHER);
        }

        // 3. le form reçoit une commande déjà remplie : 
        $form = $this->createForm(ModifierCommandeType::class, $commande);

        // ancien nb de pers, gardé avant hadleRequest le remplace
        $ancienNbPersonnes = $commande->getNbPersonnes();

        // anvienne adresse + ville
        $ancienneAdresse = $commande->getAdresseLivraison();
        $ancienneVille = $commande->getVilleLivraison();

        // 4. en post : lit les champs et les met dans $commande (avec les setters)
        $form->handleRequest($request);

        // 5. quand form envoyé et règles respectées
        if ($form->isSubmitted() && $form->isValid()) {

            // Service verificationCommande : 
            // vérif horaires + min de pers
            $verificationCommande->verifierHoraireEtNbPersonnes($form, $commande);
            $stockDisponible = $commande->getMenu()->getStock() + $ancienNbPersonnes;
            if ($commande->getNbPersonnes() > $stockDisponible) {
                $form->get('nbPersonnes')->addError(new FormError('Mission impossible, chef ! Pour cette commande, nous pouvons régaler ' . $stockDisponible . ' personnes au maximum.'));
            }

            // adresse ou ville changé ? -> true ou false
            $adresseChangee = $commande->getAdresseLivraison() !== $ancienneAdresse || $commande->getVilleLivraison() !== $ancienneVille;
            // le code postal lu dans le form car pas dans Commande
            $codePostal = $form->get('codePostal')->getData(); // null si champ vide

            // nouvelle adresse sans code postal
            if ($adresseChangee && $codePostal === null) {
                $form->get('codePostal')->addError(new FormError("Votre adresse ayant changé, il nous faut aussi votre code postal."));
            }

            // nouvelle adresse et toujours pas d'erreur : recalcul prix livraison
            if ($adresseChangee && $form->isValid()) {
                $adresseComplete = $commande->getAdresseLivraison() . ' ' . $codePostal . ' ' . $commande->getVilleLivraison();
                try {
                    $geoInfos = $calculLivraison->getGeoInfos($adresseComplete);
                    if ($geoInfos === null) {
                        $form->get('adresseLivraison')->addError(new FormError("Notre livreur tourne en rond ! Vérifiez votre adresse."));
                    } else {
                        $prixLivraison = $calculLivraison->calculerPrixLivraison($geoInfos);
                        // conversion en string + formatage
                        $commande->setPrixLivraison(number_format($prixLivraison, 2, '.', ''));
                    }
                } catch (ExceptionInterface $e) {
                    //IGN rep pas : err en haut du form - pas d'enregistrement
                    $form->addError(new FormError("Notre GPS fait la sieste : Le calcul de la livraison est indisponible. Réessayez un peu plus tard "));
                    //e::class me donnera que le type d'erreur, pas d'autres infos liées à la demande client
                    $logger->error('Modification de commande : appel IGN impossible (' . $e::class . ')');
                }
            }


            // toujours valide ?
            if ($form->isValid()) {
                $enregistrementCommande->enregistrerModification($commande, $ancienNbPersonnes);
                $this->addFlash('success', 'Votre commande a bien été modifiée.');
                return $this->redirectToRoute('app_ma_commande', ['numero' => $numero], Response::HTTP_SEE_OTHER);
            }
        }
        return $this->render('espace_utilisateur/modifier_commande.html.twig', [
            'commande' => $commande,
            'form' => $form,
        ]);
    }

    // morceau de HTML : adresse trouvée par l'IGN + prix de livraison
    // appelé par le JS de la page "modifier ma commande", n'enregistre rien
    #[Route('/mon-compte/adresse-livraison', name: 'app_adresse_livraison', methods: ['GET'])]
    public function adresseLivraison(Request $request, CalculLivraison $calculLivraison, LoggerInterface $logger): Response
    {
        // info de l'url
        $adresse = trim($request->query->getString('adresse'));
        $codePostal = trim($request->query->getString('codePostal'));
        $ville = trim($request->query->getString('ville'));

        $adresseComplete = $adresse !== '' && $ville !== '' && preg_match('/^\d{5}$/', $codePostal) === 1;

        $geoInfos = null;
        $prixLivraison = null;
        $erreurGeoCodage = false;
        if ($adresseComplete) {
            try {
                $geoInfos = $calculLivraison->getGeoInfos($adresse . ' ' . $codePostal . ' ' . $ville);
                if ($geoInfos !== null) {
                    $prixLivraison = $calculLivraison->calculerPrixLivraison($geoInfos);
                }
            } catch (ExceptionInterface $e) {
                $erreurGeoCodage = true;
                // seulement le type d'erreur, pas d'autres infos sensibles liées à l'adresse client
                $logger->error('Adresse de livraison : appel IGN impossible(' . $e::class . ')');
            }
        }
        // seulement le morceau, pas une page entière
        return $this->render('espace_utilisateur/_adresse_livraison.html.twig', [
            'adresseComplete' => $adresseComplete,
            'geoInfos' => $geoInfos,
            'prixLivraison' => $prixLivraison,
            'erreurGeocodage' => $erreurGeoCodage,
        ]);
    }
}
