<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LogoutEvent;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;


final class DeconnexionListener
{

    #[AsEventListener(priority: -1)]
    public function onLogoutEvent(LogoutEvent $event): void
    {
        // Pas de addFlash ici, ce n'est pas un controleur
        // on prend la session dans la demande en cours(le clic sur Déconnexion), que l'événement contient 
        // on récupère la session à partir de cette demande
        $session = $event->getRequest()->getSession();

        // getSession() promet seulement SessionInterface, sans getFlashBag() :
        // on vérifie que la session gère bien les messages flash avant de s'en servir
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('success', 'Vous avez été déconnecté.');
        }
    }
}
