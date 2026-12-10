<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\MenuRepository;
use App\Repository\RegimeRepository;
use App\Repository\ThemeRepository;
use App\Entity\Menu;
use Symfony\Component\HttpFoundation\Request;

final class MenuController extends AbstractController
{
    // L'attribut #[Route] relie l'URL donnée ("/menus") à cette méthode
    // si URL = "/menus" : appelle la methode index() du controleur MenuController
    #[Route('/menus', name: 'app_menus')]
    public function index(Request $request, MenuRepository $menuRepository, RegimeRepository $regimeRepository, ThemeRepository $themeRepository): Response
    // MenuRepository reçu en paramètre : Symfony le donne d'après son type (autowiring)
    {
        // query = lapartie de l'adresse après le ? 
        // get 'theme' = la valeur du champ name="theme"
        $themeId = $request->query->get('theme');
        $regimeId = $request->query->get('regime');
        // critères de rech : vide au départ = tous les menus
        $criteres = [];
        // un thème choisi seulement si la valeur n'est ni absente (null) ni vide ("")
        if ($themeId !== null && $themeId !== '') {
            $criteres['theme'] = $themeId;
        }
        // idem pour regime : 
        if ($regimeId !== null && $regimeId !== '') {
            $criteres['regime'] = $regimeId;
        }
        // [] = aucune condition (tous les menus - themes - regimes etc..)
        $menus = $menuRepository->findBy($criteres, ['id' => 'ASC']);
        $themes = $themeRepository->findBy([], ['nom' => 'ASC']);
        $regimes = $regimeRepository->findBy([], ['nom' => 'ASC']);
        // render() lit le template, fabrique le HTML et le met dans un objet Response
        return $this->render('menu/index.html.twig', [
            'menus' => $menus,
            'themes' => $themes,
            'regimes' => $regimes,
            'themeChoisi' => $themeId,
            'regimeChoisi' => $regimeId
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
