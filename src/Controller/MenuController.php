<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\MenuRepository;
use App\Entity\Menu;

final class MenuController extends AbstractController
{
    // L'attribut #[Route] relie l'URL donnée ("/menus") à cette méthode
    // en gros : pour /menus appelle la methode index() du controleur MenuController
    #[Route('/menus', name: 'app_menus')]
    public function index(MenuRepository $menuRepository): Response
    // MenuRepository reçu en paramètre : Symfony le donne d'après son type (autowiring)
    {
        // [] = aucune condition (tous les menus)
        $menus = $menuRepository->findBy([], ['id' => 'ASC']);

        // render() lit le template, fabrique le HTML et le met dans un objet Response
        return $this->render('menu/index.html.twig', [
            'menus' => $menus
        ]);
    }

    #[Route('/menus/{id}', name: 'app_menu_detail')]
    // Menu $menu : symfo lit {id}, cherche le menu avec cet id en base
    // et renvoie une 404 s'il ne le trouve pas (EntityValueResolver)
    // vendor/symfony/doctrine-bridge/ArgumentResolver/EntityValueResolver.php, Ctrl+F "object not found"
    public function detail(Menu $menu): Response
    {
        return $this->render('menu/detail.html.twig', [
            'menu' => $menu
        ]);
        // Si aucun menu n'a cet id, Symfony renvoie une page 404.
    }
}
