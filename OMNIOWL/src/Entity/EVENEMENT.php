<?php

namespace App\Entity;

use App\Enum\TypeEvenement;
use App\Repository\EVENEMENTRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EVENEMENTRepository::class)]
class EVENEMENT
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $timestamp_debut = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTimeInterface $duree = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?COMPTE $compte = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?ANNONCES $annonce = null;

    #[ORM\Column(type: Types::STRING, enumType: TypeEvenement::class)]
    private ?TypeEvenement $type_evenement = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTimestampDebut(): ?\DateTimeInterface
    {
        return $this->timestamp_debut;
    }

    public function setTimestampDebut(\DateTimeInterface $timestamp_debut): static
    {
        $this->timestamp_debut = $timestamp_debut;

        return $this;
    }

    public function getDuree(): ?\DateTimeInterface
    {
        return $this->duree;
    }

    public function setDuree(\DateTimeInterface $duree): static
    {
        $this->duree = $duree;

        return $this;
    }

    public function getCompte(): ?COMPTE
    {
        return $this->compte;
    }

    public function setCompte(?COMPTE $compte): static
    {
        $this->compte = $compte;

        return $this;
    }

    public function getAnnonce(): ?ANNONCES
    {
        return $this->annonce;
    }

    public function setAnnonce(?ANNONCES $annonce): static
    {
        $this->annonce = $annonce;

        return $this;
    }

    public function getTypeEvenement(): ?TypeEvenement
    {
        return $this->type_evenement;
    }

    public function setTypeEvenement(TypeEvenement $type_evenement): self
    {
        $this->type_evenement = $type_evenement;

        return $this;
    }
}
