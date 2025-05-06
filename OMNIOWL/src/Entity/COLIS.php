<?php

namespace App\Entity;

use App\Repository\COLISRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: COLISRepository::class)]
class COLIS
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column]
    private ?float $hauteur = null;

    #[ORM\Column]
    private ?float $longueur = null;

    #[ORM\Column]
    private ?float $largeur = null;

    #[ORM\Column]
    private ?float $poids = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $couleur_maj = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $materiau_maj = null;

    #[ORM\Column]
    private ?bool $fragile = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $infos = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?COMPTE $compte_submit = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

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

    public function getLongueur(): ?float
    {
        return $this->longueur;
    }

    public function setLongueur(float $longueur): static
    {
        $this->longueur = $longueur;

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

    public function getPoids(): ?float
    {
        return $this->poids;
    }

    public function setPoids(float $poids): static
    {
        $this->poids = $poids;

        return $this;
    }

    public function getCouleurMaj(): ?string
    {
        return $this->couleur_maj;
    }

    public function setCouleurMaj(?string $couleur_maj): static
    {
        $this->couleur_maj = $couleur_maj;

        return $this;
    }

    public function getMateriauMaj(): ?string
    {
        return $this->materiau_maj;
    }

    public function setMateriauMaj(?string $materiau_maj): static
    {
        $this->materiau_maj = $materiau_maj;

        return $this;
    }

    public function isFragile(): ?bool
    {
        return $this->fragile;
    }

    public function setFragile(bool $fragile): static
    {
        $this->fragile = $fragile;

        return $this;
    }

    public function getInfos(): ?string
    {
        return $this->infos;
    }

    public function setInfos(?string $infos): static
    {
        $this->infos = $infos;

        return $this;
    }

    public function getCompteSubmit(): ?COMPTE
    {
        return $this->compte_submit;
    }

    public function setCompteSubmit(?COMPTE $compte_submit): static
    {
        $this->compte_submit = $compte_submit;

        return $this;
    }
}
