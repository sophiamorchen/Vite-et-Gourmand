<?php

namespace App\Service;

use App\Entity\Commande;
use Doctrine\ORM\EntityManagerInterface;

//termine la commande, met à jour le stock des menus, flush en base
class EnregistrementCommande
{
    public function __construct(
        private EntityManagerInterface $em,
        private CalculPrixMenu $calculPrixMenu, // déjà dans le dossier Service, pas beosin de use
    ) {}

    // void car ne renvoie rien mais fait une action
    public function enregistrerCommande(Commande $commande, float $prixLivraison): void
    {
        $menu = $commande->getMenu(); // menu choisi dans le select

        // prix calculé à partir des infos de l'utilisateur
        // recalcul côté serveur : pas le prix affiché par JS (modifiable dans le nav)
        // menu = celui choisi dans la liste(select) du form (pas celui de l'url)
        $montantsMenu = $this->calculPrixMenu->calculer($menu, $commande->getNbPersonnes());
        $commande->setPrixMenu(number_format($montantsMenu['prixMenuFinalCentimes'] / 100, 2, '.', ''));
        $commande->setPrixLivraison(number_format($prixLivraison, 2, '.', '')); // prix deja en euros dans la classe CalculLivraison

        $commande->setDateCommande(new \DateTimeImmutable());

        // sortie exemple : VG-20261212-AD01CA
        $commande->setNumero('VG-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))));

        $menu->setStock($menu->getStock() - $commande->getNbPersonnes());

        $this->em->persist($commande);
        $this->em->flush(); // INSERT
    }

    // enregistre une commande qui a déjà été faite, modifiée par un client
    public function enregistrerModification(Commande $commande, int $ancienNbPersonnes): void
    {
        // prix du menu et stock SI nb de pers à chgé
        if ($commande->getNbPersonnes() !== $ancienNbPersonnes) {
            $menu = $commande->getMenu();

            // meme calcul que pour une nouvelle commande 
            $montantsMenu = $this->calculPrixMenu->calculer($menu, $commande->getNbPersonnes());
            $commande->setPrixMenu((number_format($montantsMenu['prixMenuFinalCentimes'] / 100, 2, '.', '')));

            // on rend les anciennes places, puis on prend les nouvelles
            $menu->setStock($menu->getStock() + $ancienNbPersonnes - $commande->getNbPersonnes());
        }
        // Pas de persist() -> la commande et le menu viennent de la base, Doctrine les surveille deja
        $this->em->flush(); // UPDATE
    }
}
