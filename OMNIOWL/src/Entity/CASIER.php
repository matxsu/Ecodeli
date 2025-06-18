<?php

namespace App\Entity;

use App\Repository\CASIERRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CASIERRepository::class)]
class CASIER
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?float $hauteur = null;

    #[ORM\Column]
    private ?float $longeur = null;

    #[ORM\Column]
    private ?float $largeur = null;

    #[ORM\Column]
    private ?bool $disponible = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?LIEUSTOCKAGE $lieu = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHauteur(): ?float
    {
        return $this->hauteur;
    }

    public function setHauteur(float $hauteur): static
    {
        $this->hauteur = $hauteur;

        return $this;
    }

    public function getLongeur(): ?float
    {
        return $this->longeur;
    }

    public function setLongeur(float $longeur): static
    {
        $this->longeur = $longeur;

        return $this;
    }

    public function getLargeur(): ?float
    {
        return $this->largeur;
    }

    public function setLargeur(float $largeur): static
    {
        $this->largeur = $largeur;

        return $this;
    }

    public function isDisponible(): ?bool
    {
        return $this->disponible;
    }

    public function setDisponible(bool $disponible): static
    {
        $this->disponible = $disponible;

        return $this;
    }

    public function getLieu(): ?LIEUSTOCKAGE
    {
        return $this->lieu;
    }

    public function setLieu(?LIEUSTOCKAGE $lieu): static
    {
        $this->lieu = $lieu;

        return $this;
    }
}
