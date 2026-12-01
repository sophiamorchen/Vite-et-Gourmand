<?php

namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

// Vérification en plus du mot de passe, pendant la connexion (activé dans security.yaml : user_checker)
class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof Utilisateur) { // sécurité : on ne vérifie que nos utilisateurs 
            return;
        }

        if (!$user->isActif()) { // compte désactivé (colonne actif = false) : connexion refusée
            throw new CustomUserMessageAccountStatusException("Ce compte a été désactivé. Pour toute question, veuillez nous contacter via la page Contact.");
        }
    }

    // Après la vérification du mot de passe : rien à vérifier pour l'instant (méthode exigée par l'interface)
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void {}
}
