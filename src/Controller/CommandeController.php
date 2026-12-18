<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Menu;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CommandeController extends AbstractController
{
    // id du menu obligatoire dans l'url (symfo le lit et le lie à l'entité, 404 s'il ne trouve pas )
    // doc : https://symfony.com/doc/7.4/doctrine.html#automatically-fetching-objects-entityvalueresolver
    #[Route('/menus/{id}/commander', name: 'app_commande')]
    // route accessible aux personnes connectées uniquement
    // doc : https://symfony.com/doc/7.4/security.html#securing-controllers-and-other-code
    #[IsGranted('IS_AUTHENTICATED')]
    public function index(Menu $menu): Response
    {
        return $this->render('commande/index.html.twig', [
            'menu' => $menu,
        ]);
    }
}
