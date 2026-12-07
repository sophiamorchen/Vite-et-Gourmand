<?php

namespace App\Twig;

use App\Repository\HoraireRepository; // Pour pouvoir écrire le type HoraireRepository (autowiring)
use Twig\Attribute\AsTwigFunction; // Pour pouvoir écrire #[AsTwigFunction]

// fonction twig horaires(); utilisable dans tous les templates (dont base.html.twig)
// symfo trouve la classe tout seul grâce à l'attribut AsTwigFunction (autoconfiguration)
// vérif : debug:twig --filter=horaires

final class HoraireExtension
{
    // Le repo arrive par le constructeur, pas en param de horaires()
    // horaires() est appelé par twig, QUI NE PEUT PAS FOURNIR DE REPO
    // symfo fait le new et donne le repo grâce à son type (autowiring)
    public function __construct(
        private HoraireRepository $horaireRepository, // props crée + remplie au "new"
    ) {}
    #[AsTwigFunction('horaires')]
    public function horaires(): array
    {
        // [] = aucune condition ; puis tri par id croissant (ordre d'insertion)
        $horaires = $this->horaireRepository->findBy([], ['id' => 'ASC']);
        return $horaires;
    }
}
