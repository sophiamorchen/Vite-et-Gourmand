<?php

namespace App\Entity;

// Pas de use App\Entity\Utilisateur : les deux classes sont dans le même namespace App\Entity, PHP la trouve tout seul (comme dans commande.php)

//Le repository de cette entité
use App\Repository\ResetPasswordRequestRepository;
// Les attributs de mapping (#[ORM\Entity], #[ORM\Column])
use Doctrine\ORM\Mapping as ORM;
// L'interface du bundle : les 5 méthodes à utiliser
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordRequestInterface;
// Le trait du bundle : 4 colonnes + 4 méthodes toutes faites
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordRequestTrait;

// une ligne de reset_password_request
#[ORM\Entity(repositoryClass: ResetPasswordRequestRepository::class)]
class ResetPasswordRequest implements ResetPasswordRequestInterface
{
    // colle ici : selector, hashedToken, requestedAt, expiresAt et leurs méthodes
    use ResetPasswordRequestTrait;

    // -- colonnes écrites par moi

    // id : clé primaire, fabriquée par la base (AUTO_INCREMENT)
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // user: qui a demandé le lien
    // Propriété "user" imposée par le trait du repository du bundle (requête DQL "t.user")
    // Source : vendor/symfonycasts/reset-password-bundle/src/Persistence/Repository/ResetPasswordRequestRepositoryTrait.php, Ctrl+F "t.user = :user"
    // colonne nommée à la main "utilisateur_id"
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'utilisateur_id', nullable: false)]
    private ?Utilisateur $user = null;

    // Appelé par le repository au moment du new : la demande est créée complète, d'un coup
    // initialize() vient du trait : remplit requestedAt (maintenant), expiresAt, selector, hashedToken
    // Source : vendor/symfony/maker-bundle/src/Maker/MakeResetPassword.php, Ctrl+F "addConstructor"
    public function __construct(Utilisateur $user, \DateTimeInterface $expiresAt, string $selector, string $hashedToken)
    {
        $this->user = $user;
        $this->initialize($expiresAt, $selector, $hashedToken);
    }

    // pas de setId() : c'est la base qui donne l'id
    public function getId(): ?int
    {
        return $this->id;
    }

    // Nom imposé par l'interface du bundle
    // Source : vendor/symfonycasts/reset-password-bundle/src/Model/ResetPasswordRequestInterface.php, Ctrl+F "getUser"
    public function getUser(): Utilisateur
    {
        return $this->user;
    }
}
