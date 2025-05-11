<?php

namespace App\Entity;

use App\Repository\LIEUSTOCKAGERepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LIEUSTOCKAGERepository::class)]
class LIEUSTOCKAGE
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?float $longeur = null;

    #[ORM\Column]
    private ?float $largeur = null;

    #[ORM\Column]
    private ?float $hauteur = null;

    #[ORM\Column(nullable: true)]
    private ?float $prix_moyen_locationnn = null;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?self $lieu = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getHauteur(): ?float
    {
        return $this->hauteur;
    }

    public function setHauteur(float $hauteur): static
    {
        $this->hauteur = $hauteur;

        return $this;
    }

    public function getPrixMoyenLocationnn(): ?float
    {
        return $this->prix_moyen_locationnn;
    }

    public function setPrixMoyenLocationnn(?float $prix_moyen_locationnn): static
    {
        $this->prix_moyen_locationnn = $prix_moyen_locationnn;

        return $this;
    }

    public function getLieu(): ?self
    {
        return $this->lieu;
    }

    public function setLieu(?self $lieu): static
    {
        $this->lieu = $lieu;

        return $this;
    }
}
