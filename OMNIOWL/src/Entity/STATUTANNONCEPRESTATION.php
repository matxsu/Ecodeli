<?php

namespace App\Entity;

use App\Repository\STATUTANNONCEPRESTATIONRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: STATUTANNONCEPRESTATIONRepository::class)]
class STATUTANNONCEPRESTATION
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?ANNONCESPRESTATAIRE $id_annonce_prestation = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?PRESTATAIRE $id_prestataire = null;

    #[ORM\Column(length: 255)]
    private ?string $statut = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $timestamp = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_heure_proposed = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_heure_fin_proposed = null;

    #[ORM\Column(nullable: true)]
    private ?float $prix = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdAnnoncePrestation(): ?ANNONCESPRESTATAIRE
    {
        return $this->id_annonce_prestation;
    }

    public function setIdAnnoncePrestation(?ANNONCESPRESTATAIRE $id_annonce_prestation): static
    {
        $this->id_annonce_prestation = $id_annonce_prestation;

        return $this;
    }

    public function getIdPrestataire(): ?PRESTATAIRE
    {
        return $this->id_prestataire;
    }

    public function setIdPrestataire(?PRESTATAIRE $id_prestataire): static
    {
        $this->id_prestataire = $id_prestataire;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getTimestamp(): ?\DateTimeImmutable
    {
        return $this->timestamp;
    }

    public function setTimestamp(\DateTimeImmutable $timestamp): static
    {
        $this->timestamp = $timestamp;

        return $this;
    }

    public function getDateHeureProposed(): ?\DateTimeInterface
    {
        return $this->date_heure_proposed;
    }

    public function setDateHeureProposed(?\DateTimeInterface $date_heure_proposed): static
    {
        $this->date_heure_proposed = $date_heure_proposed;

        return $this;
    }

    public function getDateHeureFinProposed(): ?\DateTimeInterface
    {
        return $this->date_heure_fin_proposed;
    }

    public function setDateHeureFinProposed(?\DateTimeInterface $date_heure_fin_proposed): static
    {
        $this->date_heure_fin_proposed = $date_heure_fin_proposed;

        return $this;
    }

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(?float $prix): static
    {
        $this->prix = $prix;

        return $this;
    }
}
