<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LogoutEvent;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;

final class DeconnexionListener
{
    // Ce fichier NE déconnecte PAS : il réagit pendant que Symfony déconnecte.
    // La vraie déconnexion : vendor/symfony/security-http/Firewall/LogoutListener.php,
    // méthode authenticate() (pièce du firewall main). Ctrl+F :
    //   - "dispatch($logoutEvent)" : envoie LogoutEvent -> appelle TOUS les écouteurs
    //   - "setToken(null)"         : ensuite, Symfony oublie qui est connecté
    // L'ordre des écouteurs ne se voit pas dans ce fichier (une seule ligne dispatch).
    // Pour le voir : debug:event-dispatcher LogoutEvent --dispatcher=security.event_dispatcher.main

    // Symfony devine l'événement grâce au type du paramètre (LogoutEvent).
    // voir vendor/symfony/security-http/Event/LogoutEvent.php
    // priority: -1 -> passe APRÈS SessionLogoutListener (priorité 0), qui vide la session :
    // sinon mon message flash serait effacé (chiffre plus grand = exécuté plus tôt, doc 7.4 event_dispatcher.rst)
    // SessionLogoutListener : vendor/symfony/security-http/EventListener/SessionLogoutListener.php,
    // méthode onLogout(), Ctrl+F "invalidate()". C'est un écouteur comme le mien
    // (dossier EventListener/), à ne pas confondre avec LogoutListener (dossier Firewall/).
    #[AsEventListener(priority: -1)]
    public function onLogoutEvent(LogoutEvent $event): void
    {
        // Pas de addFlash() ici : cette méthode n'existe que dans un contrôleur.
        // L'événement contient la demande en cours (le clic sur Déconnexion) :
        // on récupère la session à partir de cette demande.
        $session = $event->getRequest()->getSession();

        // getSession() promet seulement SessionInterface, qui n'a pas getFlashBag() :
        // on vérifie que la session gère bien les messages flash avant de s'en servir.
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('success', 'Vous avez été déconnecté.');
        }
    }
}
