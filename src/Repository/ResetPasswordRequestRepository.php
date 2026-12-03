<?php

namespace App\Repository;

use App\Entity\ResetPasswordRequest;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use DateTimeInterface;
use Doctrine\Persistence\ManagerRegistry;
// L'interface du bundle : les 7 méthodes promises
use SymfonyCasts\Bundle\ResetPassword\Persistence\ResetPasswordRequestRepositoryInterface;
// Le trait du bundle : 6 méthodes toutes faites (find, persist, remove...)
use SymfonyCasts\Bundle\ResetPassword\Persistence\Repository\ResetPasswordRequestRepositoryTrait;
// Type de retour de createResetPasswordRequest(), imposé par l'interface
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordRequestInterface;

/**
 * @extends ServiceEntityRepository<ResetPasswordRequest>
 */
// Source : vendor/symfony/maker-bundle/src/Maker/MakeResetPassword.php, Ctrl+F "Generate ResetPasswordRequestRepository"
class ResetPasswordRequestRepository extends ServiceEntityRepository implements ResetPasswordRequestRepositoryInterface
{
    // Colle ici les 6 méthodes du bundle
    use ResetPasswordRequestRepositoryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        // Dit à la classe parente quelle entité ce repository gère (comme dans 
        parent::__construct($registry, ResetPasswordRequest::class);
    }

    // La 7e méthode, à écrire nous-mêmes : le bundle l'appelle pour créer une demande
    // $user reste typé "object" comme dans l'interface ; c'est bien un Utilisateur (PHPDoc ci-dessous)
    // Source : vendor/symfonycasts/reset-password-bundle/src/Persistence/ResetPasswordRequestRepositoryInterface.php, Ctrl+F "createResetPasswordRequest"
    /**
     * @param Utilisateur $user
     */
    public function createResetPasswordRequest(object $user, DateTimeInterface $expiresAt, string $selector, string $hashedToken): ResetPasswordRequestInterface
    {
        return new ResetPasswordRequest($user, $expiresAt, $selector, $hashedToken);
    }
}
