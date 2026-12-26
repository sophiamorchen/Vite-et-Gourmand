<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Menu;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Commande;
use App\Form\CommandeType;
use Symfony\Component\HttpFoundation\Request; // La requête HTTP (ce qu'envoie le nav)
use App\Repository\HoraireRepository;
use Symfony\Component\Form\FormError; // erreur custom
use App\Service\CalculPrixMenu;
use App\Service\CalculLivraison;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface; // toutes les erreurs du client HTTP (geocodage en panne etc... )
use Psr\Log\LoggerInterface; // le logger de symfony (écrit dans var/log/dev.log en local)
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\CommandeRepository;
use Symfony\Component\Mailer\MailerInterface; // service qui envoie les mails
use Symfony\Bridge\Twig\Mime\TemplatedEmail; // un email dont le texte vient d'un template Twig
use Symfony\Component\Mailer\Exception\TransportExceptionInterface; // l'envoie du mail a échoué








final class CommandeController extends AbstractController
{
    // id du menu obligatoire dans l'url (symfo le lit et le lie à l'entité, 404 s'il ne trouve pas )
    // doc : https://symfony.com/doc/7.4/doctrine.html#automatically-fetching-objects-entityvalueresolver
    #[Route('/menus/{id}/commander', name: 'app_commande', methods: ['GET', 'POST'])] // Get affiche le form, Post recupère ce qui a été tapé

    // route accessible aux personnes connectées uniquement
    // doc : https://symfony.com/doc/7.4/security.html#securing-controllers-and-other-code
    #[IsGranted('IS_AUTHENTICATED')]
    public function index(Menu $menu, Request $request, HoraireRepository $horaireRepository, CalculPrixMenu $calculPrixMenu, CalculLivraison $calculLivraison, LoggerInterface $logger, EntityManagerInterface $em, MailerInterface $mailer): Response
    {

        $commande = new Commande();
        $commande->setMenu($menu); // le menu de l'adresse (/menus/{id}/commander) -> le form va le lire pour le pré selectionner
        $form = $this->createForm(CommandeType::class, $commande);
        $form->handleRequest($request); // en POST : lit ce qui est envoyé et appelle les setters (setLivraison ...)
        if ($form->isSubmitted() && $form->isValid()) {
            //horaires
            $jours = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];
            $jourChoisi = $jours[$commande->getDatePrestation()->format('N')]; // me donne le numero du jour de la semaine
            $horaireJourChoisi = $horaireRepository->findOneBy(['jour' => $jourChoisi]);

            if ($horaireJourChoisi->getHeureOuverture() === null) { // lundi = null en bdd
                $form->get('datePrestation')->addError(new FormError('Le ' . $jourChoisi . ' nos casseroles font la grasse matinée, choisissez un autre jour'));
            } else {

                $heureChoisie = $commande->getHeureLivraison()->format('H:i');
                $ouverture = $horaireJourChoisi->getHeureOuverture()->format('H:i');
                $fermeture = $horaireJourChoisi->getHeureFermeture()->format('H:i');
                if ($heureChoisie < $ouverture || $heureChoisie > $fermeture) {
                    $form->get('heureLivraison')->addError(new FormError('Le ' . $jourChoisi . ' nos livreurs roulent seulement entre ' . $ouverture . ' et ' . $fermeture));
                }
            }
            // min pers choisi
            $nbPersonnesMinRequis = $commande->getMenu()->getNbPersonneMinimum();
            if ($commande->getNbPersonnes() < $nbPersonnesMinRequis) {
                $form->get('nbPersonnes')->addError(new FormError('Invitez les voisins !  Ce menu se commande à partir de ' . $nbPersonnesMinRequis . ' personnes minimum.'));
            }

            //stock du menu choisi
            $stockMenu = $commande->getMenu()->getStock();
            if ($stockMenu < $commande->getNbPersonnes()) {
                $form->get('nbPersonnes')->addError(new FormError('Mission impossible, chef ! Il nous reste de quoi régaler ' . $stockMenu . ' personne(s), pas une de plus!'));
            }

            if ($form->isValid()) {
                // recalcul côté serveur : pas de prix affiché par JS (modifiable dans le nav)
                // menu = celui choisi dans la liste du form (pas forcément celui de l'url)
                $montantsMenu = $calculPrixMenu->calculer($commande->getMenu(), $commande->getNbPersonnes()); // getNbPersonne forcément juste, on est dans le second isValid(), verif déjà faite

                // code postal : champ mapped = false donc pas dans $commande, donc lu dans le fomr directement
                $codePostal = $form->get('codePostal')->getData();
                $adresseComplete = $commande->getAdresseLivraison() . ' ' . $codePostal . ' ' . $commande->getVilleLivraison();

                // meme calcul que dans prix() : geocodage puis prix de livraison
                try {
                    $geoInfos = $calculLivraison->getGeoInfos($adresseComplete);
                    if ($geoInfos === null) {
                        // erreur sous le champ, form invalide -> 422
                        $form->get('adresseLivraison')->addError(new FormError('Notre livreur tourne en rond! Vérifiez votre adresse.'));
                    } else {
                        $prixLivraison = $calculLivraison->calculerPrixLivraison($geoInfos);

                        // champs NOT NULL que le form remplit pas
                        $commande->setDateCommande(new \DateTimeImmutable());
                        $commande->setUtilisateur($this->getUser());

                        // number_format renvoie le prixMenuFinalCentimes en string, puis conversion en DECIMAL fait par la BDD !
                        // montantsMenu renvoie le tableau que retourne la methode calculer de la classe CalculPrixMenu
                        // reconversion en euros ici : 
                        $commande->setPrixMenu(number_format($montantsMenu['prixMenuFinalCentimes'] / 100, 2, '.', ''));
                        $commande->setPrixLivraison(number_format($prixLivraison, 2, '.', ''));

                        //numero de la commande
                        $commande->setNumero('VG-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))));

                        // mise à jour du stock
                        $menuChoisi = $commande->getMenu();
                        $menuChoisi->setStock($menuChoisi->getStock() - $commande->getNbPersonnes());
                        $em->persist($commande);
                        $em->flush();

                        // mail de confirmation, après le flush() : la commande est déjà enregistrée si l'envoi échoue
                        // doc : https://symfony.com/doc/7.4/mailer.html
                        // pâs de "from" : expéditeur déjà enregistré dans mailer.yaml
                        $email = (new TemplatedEmail())
                            ->to($commande->getUtilisateur()->getEmail())
                            ->subject('Votre commande ' . $commande->getNumero() . ' est bien enregistrée')
                            ->textTemplate('emails/confirmation_commande.txt.twig')
                            ->context(['commande' => $commande]); // les données du template, comme dans un render()

                        try {
                            $mailer->send($email);
                            $this->addFlash('success', 'Un email de confirmation vient de vous être envoyé')
                        } catch (TransportExceptionInterface $e) {
                            // trace sans données personnelles : l'id et le type d'erreur 
                            $logger->error('Échec envoi mail de commande (commande ' . $commande->getId() . ' ) : ' . $e::class);
                            $this->addFlash('warning', "Votre commande est bien enregistrée, mais l'email de confirmation n'a pas pu être envoyé");
                        }


                        // redirection après l'enregistrement
                        // 303 (SEE_OTHER) = "va lire cette autre adresse en GET", attendu par turbo après un form
                        return $this->redirectToRoute('app_commande_confirmation', [
                            'numero' => $commande->getNumero(), // rempli le {numero} dans l'adresse ; symfo fabrique l'URL avec ce numéro
                        ], Response::HTTP_SEE_OTHER);
                    }
                } catch (ExceptionInterface $e) {
                    // IGN ne rép pas, erreur en haut du form (pas liée à un champ) + trace dans le logger ss données perso
                    $form->addError(new FormError('Notre GPS fait la sieste ! Le calcul de la livraison est indisponible. Réessayez un peu plus tard'));
                    $logger->error('Commande : appel IGN impossible (' . $e::class . ')');
                }
            }
        }
        return $this->render('commande/index.html.twig', [
            'menu' => $menu,
            'form' => $form
        ]);
    }


    // page de confirmation, après l'enregistrement
    // {numero} : le numero de la commande, pas l'id qui en dit trop
    #[Route('/commande/{numero}', name: 'app_commande_confirmation', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function confirmation(string $numero, CommandeRepository $commandeRepository): Response
    {
        // des DEUX conditions : ce numero ET cette personne connectée
        $commande = $commandeRepository->findOneBy([
            'numero' => $numero, // numero reçu de l'URL
            'utilisateur' => $this->getUser(),
        ]);

        // null = numéro inexistant ou commande de quelqu'un d'autre => même rep ! (sécu)
        if ($commande === null) {
            throw $this->createNotFoundException('Commande introuvable');
        }
        return $this->render(
            'commande/confirmation.html.twig',
            [
                'commande' => $commande,
            ]
        );
    }


    // Morceau de HTML du prix, demandé par le JS de la page de commande (fetch)
    // Route à part : la page affiche le formulaire, ce morceau n'affiche que le prix
    #[Route('/menus/{id}/commander/prix', name: 'app_commande_prix', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function prix(Menu $menu, Request $request, CalculPrixMenu $calculPrixMenu, CalculLivraison $calculLivraison, LoggerInterface $logger): Response
    {

        // ?nbPersonnes=13 dans l'adresse ; si vide ou pas un entier -> null (au lieu d'une erreur 400 (bad request)) -> 0
        // filter() : vendor/symfony/http-foundation/InputBag.php ; FILTER_NULL_ON_FAILURE = renvoyer null si la valeur n'est pas valide
        // remplacé getInt() par filter() : Pourquoi ? pour la fonction connect et calculer() dans prix_commande_controller.js. pas de nbPersonne sélectionné = erreur 
        $nbPersonnesChoisi = $request->query->filter('nbPersonnes', 0, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? 0;

        // TABLEAU : prixSansReductionCentimes, reductionCentimes, prixMenuFinalCentimes
        $montantsMenu = null; // null = pas de prix
        if ($nbPersonnesChoisi >= $menu->getNbPersonneMinimum()) {
            $montantsMenu = $calculPrixMenu->calculer($menu, $nbPersonnesChoisi);
        }

        // Adresse de livraison : 3 morceaux dans l'URL (?adresse=... &codePostal=... &ville=)
        // getString() -> cast en string, '' si absent ; (utile dans le cas d'un null) ; get() fonctionne aussi mais renvoie null si param absent et trim(null) est déprécié depuis PHP 8.1
        // getString() : vendor/symfony/http-foundation/InputBag.php
        $adresse = trim($request->query->getString('adresse'));
        $codePostal = trim($request->query->getString('codePostal'));
        $ville = trim($request->query->getString('ville'));

        // morceau vide -> pas d'adresse -> pas d'appel à l'IGN inutile
        // code postal : mauvais format -> pas d'appel non plus

        $adresseComplete = null;
        $codePostalInvalide = false;
        if ($adresse !== '' && $codePostal !== '' && $ville !== '') {
            // pareil que dans CommandType Assert\Regex) : 5 chiffres
            // preg_match renvoie 1 si ok, 0 sinon
            if (preg_match('/^\d{5}$/', $codePostal) === 1) {
                $adresseComplete = $adresse . ' ' . $codePostal . ' ' . $ville;
            } else {
                $codePostalInvalide = true;
            }
        }

        // calcul de l'IGN seulement si l'adresse !== null
        // getGeoInfos() renvoie le 1er res entier, ou null si l'IGN ne trouve rien
        $geoInfos = null; // null = pas d'appel
        $prixLivraison = null; // float en euros, null pas calculé
        $erreurGeocodage = false;
        if ($adresseComplete !== null) {
            try {
                $geoInfos = $calculLivraison->getGeoInfos($adresseComplete);
                if ($geoInfos !== null) {
                    $prixLivraison = $calculLivraison->calculerPrixLivraison($geoInfos);
                }
                // IGN en panne, code d'erreur(maintenance), réponse illisible(ex: toArray reçoit une page html)
                // doc : https://symfony.com/doc/7.4/http_client.html#handling-exceptions 

            } catch (ExceptionInterface $e) {
                $erreurGeocodage = true;
                // trace pour moi, sans données perso de l'utilisateur : $e->getMessage() contient l'url = bad
                // $e::class = seulement le type de l'erreur (ex: TransportException)
                // doc : https://symfony.com/doc/7.4/logging.html#logging-a-message

                $logger->error('Calcul de livraison : Appel IGN impossible (' . $e::class . ')');
            }
        }


        // pas de base.html.twig : seulement le morceau (comme menu/_cartes.html.twig)
        return $this->render('commande/_prix.html.twig', [
            'menu' => $menu,
            'nbPersonnes' => $nbPersonnesChoisi,
            'montantsMenu' => $montantsMenu,
            'adresseComplete' => $adresseComplete,
            'geoInfos' => $geoInfos,
            'codePostalInvalide' => $codePostalInvalide,
            'prixLivraison' => $prixLivraison,
            'erreurGeocodage' => $erreurGeocodage

        ]);
    }
}
