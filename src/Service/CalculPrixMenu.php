<?php

namespace App\Service;

use App\Entity\Menu;

// calcule le prix d'un menu en CENTIMES (int)
// Pouruqoi ? => un float n'est pas exact (0.1 + 0.7 = 0.7999...)
// INT toujours juste
class CalculPrixMenu
{
    public function calculer(Menu $menu, int $nbPersonnes): array
    {

        $prixMenuCentimes = $this->convertionEnCentimes($menu->getPrix());
        $minimum = $menu->getNbPersonneMinimum();

        // multiplier avant de diviser -> un seul arrondi, à la fin
        // si on divise d'abord => on arrondit le prix par pers puis on multiplie d'erreur
        // round arrondit au centime le plus proche -> avec (int) (pas obligatoire, je n'ai pas "declare(strict_types=1)") : le résultat redevient un entier
        $prixSansReductionCentimes = (int) round($prixMenuCentimes * $nbPersonnes / $minimum);

        // réduction de 10% si au moins 5 personnes de plus que le minimum
        $reductionCentimes = 0;
        if ($nbPersonnes >= $minimum + 5) {
            // x 10 /100 en entiers, pas x 0.1 qui ets un float
            $reductionCentimes = (int) round($prixSansReductionCentimes * 10 / 100);
        }

        // On soustrait la réduction (pas de float(ex: pas x 0.9 (90%))) : 
        // les 3 montants tombent toujours juste
        return [
            'prixSansReductionCentimes' => $prixSansReductionCentimes,
            'reductionCentimes' => $reductionCentimes,
            'prixMenuFinalCentimes' => $prixSansReductionCentimes - $reductionCentimes
        ];
    }

    // ex: "280.99" (string : en bdd => DECIMAL : donne du texte, pour rester exact) -> 28099 (int)
    // étape 1 :(float) "280.99" -> texte transformé en nb à virgule, mais PAS exact en mémoire : 280.99000000000000909…
    // étape 2 : x 100 -> résultat tombe juste à coté du bon nombre:
    //                  "280.10" -> 28010.0000000000036 (au dessus)
    //                  "1.15" -> 114.99999999999998 (en dessous)
    // étape 3 : round() : ARRONDT à l'entier le PLUS PROCHE
    // étape 4 :(int) : cast en entier en coupant APRES LA VIRGULE (après le round on a : ".0")

    private function convertionEnCentimes(string $prix): int
    {
        return (int) round((float) $prix * 100);
    }
}
