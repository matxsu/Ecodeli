<?php

namespace App\Entity;

use App\Repository\STATUTANNONCETRAJETRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: STATUTANNONCETRAJETRepository::class)]
class STATUTANNONCETRAJET
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?ANNONCESTRAJETS $id_annonce_trajet = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?LIVREUR $id_livreur = null;

    #[ORM\Column(length: 255)]
    private ?string $statut = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $timestamp = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_heure_proposed = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_heure_arrivee_proposed = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $prix = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdAnnonceTrajet(): ?ANNONCESTRAJETS
    {
        return $this->id_annonce_trajet;
    }

    public function setIdAnnonceTrajet(?ANNONCESTRAJETS $id_annonce_trajet): static
    {
        $this->id_annonce_trajet = $id_annonce_trajet;

        return $this;
    }

    public function getIdLivreur(): ?LIVREUR
    {
        return $this->id_livreur;
    }

    public function setIdLivreur(?LIVREUR $id_livreur): static
    {
        $this->id_livreur = $id_livreur;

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

    public function getDateHeureArriveeProposed(): ?\DateTimeInterface
    {
        return $this->date_heure_arrivee_proposed;
    }

    public function setDateHeureArriveeProposed(?\DateTimeInterface $date_heure_arrivee_proposed): static
    {
        $this->date_heure_arrivee_proposed = $date_heure_arrivee_proposed;

        return $this;
    }

    public function getPrix(): ?string
    {
        return $this->prix;
    }

    public function setPrix(?string $prix): static
    {
        $this->prix = $prix;

        return $this;
    }
}
