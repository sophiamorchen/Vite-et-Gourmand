<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity; // règle : "valeur unique en base"
use Symfony\Component\Validator\Constraints as Assert; // sert à poser des règles, ici vérifiées par php (il doit passer par un validator, Ex: pendant un "$form->isValid" ), pour TOUT utilisateur (vs: Assert dans constraints de Form : un form en particulier)
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface; //L'interface "a un mot de passe"
use Symfony\Component\Security\Core\User\UserInterface; // l'interface : "peut se connecter"


#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[UniqueEntity(fields: ['email'])] // deux comptes ne peuvent pas avoir le meme email
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface // peut se connecter et a un mot de passe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prenom = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nom = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $ville = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $telephone = null;

    #[ORM\Column(length: 255, unique: true)]
    #[Assert\NotBlank] // entrée email : obligatoire (validator - coté serveur)
    #[Assert\Email] // au format email (validator - coté serveur)
    #[Assert\Length(max: 255)] // pas plus que la colonne (validator - coté serveur)
    private ?string $email = null; // case peut être vide et commence vide -> quand l'objet est crée

    #[ORM\Column(length: 255)]
    private ?string $motDePasse = null;

    #[ORM\Column(length: 5, nullable: true)]
    private ?string $codePostal = null;

    #[ORM\Column(options: ['default' => true])]
    private ?bool $actif = true;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Role $role = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $adresse = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): static
    {
        $this->ville = $ville;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static // méthode accepte de reçevoir du vide -> quand le formulaire remplit l'objet
    {
        $this->email = $email;

        return $this;
    }

    //exigé par l'interface : Symfony appelle getPassword(), pas getMotDePasse()
    public function getPassword(): ?string
    {
        return $this->motDePasse; // renvoie le mot de passe haché (ce qui est en base)
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;   // cast en string : l'interface interdit de renvoyer null, mais la propriété $email peut être null (objet neuf, avant que le formulaire la remplisse)
    }

    public function getRoles(): array
    {
        return [$this->role->getNom()]; // un seul role, mis dans un tableau, attendu par Symfony
    }

    // pour effacer les mots de passe gardés en clair
    #[\Deprecated] // déprécié depuis Symfony 7.3, Symfony ne l'appelle plus et n'affiche pas d'avertissement, mais doit être présent obligatoirement (présent dans l'interface UserInterface)
    public function eraseCredentials(): void {}

    // Ce qui est rangé dans la session à la fin de chaque page d'un utilisateur connecté: tout l'objet Utilisateur, sauf le vrai hash du mdp
    public function __serialize(): array
    {
        $data = (array) $this; // cast en tableau : toutes les props de l'objet Utilisateur
        // remplace le hash bcrypt par son empreinte crc32c (8 caractères) ; Symfony la compare à chaque page
        $data["\0" . self::class . "\0motDePasse"] = hash('crc32c', $this->motDePasse);
        return $data;
    }

    public function setMotDePasse(string $motDePasse): static
    {
        $this->motDePasse = $motDePasse;

        return $this;
    }


    public function getCodePostal(): ?string
    {
        return $this->codePostal;
    }

    public function setCodePostal(?string $codePostal): static
    {
        $this->codePostal = $codePostal;

        return $this;
    }

    public function isActif(): ?bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    public function getRole(): ?Role
    {
        return $this->role;
    }

    public function setRole(?Role $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): static
    {
        $this->adresse = $adresse;

        return $this;
    }
}
