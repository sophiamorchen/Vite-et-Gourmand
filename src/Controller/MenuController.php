<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\MenuRepository;
use App\Repository\RegimeRepository;
use App\Repository\ThemeRepository;
use App\Entity\Menu;

final class MenuController extends AbstractController
{
    // L'attribut #[Route] relie l'URL donnée ("/menus") à cette méthode
    // si URL = "/menus" : appelle la methode index() du controleur MenuController
    #[Route('/menus', name: 'app_menus')]
    public function index(MenuRepository $menuRepository, RegimeRepository $regimeRepository, ThemeRepository $themeRepository): Response
    // MenuRepository reçu en paramètre : Symfony le donne d'après son type (autowiring)
    {
        // [] = aucune condition (tous les menus - themes - regimes etc..)
        $menus = $menuRepository->findBy([], ['id' => 'ASC']);
        $themes = $themeRepository->findBy([], ['nom' => 'ASC']);
        $regimes = $regimeRepository->findBy([], ['nom' => 'ASC']);
        // render() lit le template, fabrique le HTML et le met dans un objet Response
        return $this->render('menu/index.html.twig', [
            'menus' => $menus,
            'themes' => $themes,
            'regimes' => $regimes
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
