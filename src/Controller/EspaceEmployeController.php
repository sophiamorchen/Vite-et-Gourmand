<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EspaceEmployeController extends AbstractController
{
    #[Route('/employe/commandes', name: 'app_employe_commandes', methods: ['GET'])]
    public function commandesClient(): Response
    {
        return $this->render('espace_employe/commandes.html.twig');
    }
}
