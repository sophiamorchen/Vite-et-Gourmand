<?php

namespace App\Entity;

use App\Repository\ImageRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ImageRepository::class)]
class Image
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $cheminImg = null;

    #[ORM\ManyToOne(inversedBy: 'images')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')] // la base supprime les images d'un menu supprimé
    private ?Menu $menu = null;

    #[ORM\Column(length: 255)]
    private ?string $texteAlt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCheminImg(): ?string
    {
        return $this->cheminImg;
    }

    public function setCheminImg(string $cheminImg): static
    {
        $this->cheminImg = $cheminImg;

        return $this;
    }

    public function getMenu(): ?Menu
    {
        return $this->menu;
    }

    public function setMenu(?Menu $menu): static
    {
        $this->menu = $menu;

        return $this;
    }

    public function getTexteAlt(): ?string
    {
        return $this->texteAlt;
    }

    public function setTexteAlt(string $texteAlt): static
    {
        $this->texteAlt = $texteAlt;

        return $this;
    }
}
