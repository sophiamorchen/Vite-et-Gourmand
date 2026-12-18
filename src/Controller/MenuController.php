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
    // #[Route] = attribut
    // si URL = "/menus" : appelle la methode index() du controleur MenuController
    #[Route('/menus', name: 'app_menus')]
    public function index(Request $request, MenuRepository $menuRepository, RegimeRepository $regimeRepository, ThemeRepository $themeRepository): Response
    // MenuRepository reçu en paramètre : Symfony le donne d'après son type (autowiring)
    {
        // query = partie de l'adresse après le ?
        // get('theme') = la valeur du champ name="theme"
        $themeId = $request->query->get('theme');
        $regimeId = $request->query->get('regime');
        $nbPersonnes = $request->query->get('nbPersonnes');
        $prixMin = $request->query->get('prixMin');
        $prixMax = $request->query->get('prixMax');

        $menus = $menuRepository->findAvecFiltres($themeId, $regimeId, $nbPersonnes, $prixMin, $prixMax);

        // demande de mon JS (fetch avec l'en tête X-Requested-With): seulement les cartes, pas la page entière
        // vendor/symfony/http-foundation/Request.php, méthode isXmlHttpRequest()
        if ($request->isXmlHttpRequest()) {
            return $this->render('menu/_cartes.html.twig', [
                'menus' => $menus, // le fragment n'a besoin que des menus 
            ]);
        }

        $themes = $themeRepository->findBy([], ['nom' => 'ASC']);
        $regimes = $regimeRepository->findBy([], ['nom' => 'ASC']);
        // render() lit le template, fabrique le HTML et le met dans un objet Response
        return $this->render('menu/index.html.twig', [
            'menus' => $menus,
            'themes' => $themes,
            'regimes' => $regimes,
            'themeChoisi' => $themeId,
            'regimeChoisi' => $regimeId,
            'nbPersonnesChoisi' => $nbPersonnes,
            'prixMinChoisi' => $prixMin,
            'prixMaxChoisi' => $prixMax
        ]);
    }

    #[Route('/menus/{id}', name: 'app_menu_detail')]
    // Menu $menu : symfo lit {id}, cherche le menu avec cet id en base
    // doc : https://symfony.com/doc/7.4/doctrine.html#automatically-fetching-objects-entityvalueresolver
    // vendor/symfony/doctrine-bridge/ArgumentResolver/EntityValueResolver.php, Ctrl+F "object not found"
    public function detail(Menu $menu): Response
    {
        return $this->render('menu/detail.html.twig', [
            'menu' => $menu,
        ]);
        // Si aucun menu n'a cet id, Symfony renvoie une page 404 (EntityValueResolver)
    }
}
