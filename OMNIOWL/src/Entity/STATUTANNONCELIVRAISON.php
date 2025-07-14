<?php

namespace App\Entity;

use App\Repository\STATUTANNONCELIVRAISONRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: STATUTANNONCELIVRAISONRepository::class)]
class STATUTANNONCELIVRAISON
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?ANNONCESLIVRAISONS $id_annonce_livraison = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?LIVREUR $id_livreur = null;

    #[ORM\Column(length: 255)]
    private ?string $statut = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne]
    private ?LIEUXCONNU $id_lieu_arrivee_proposed = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $timestamp = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_heure_proposed = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_time_arrivee_proposed = null;

    #[ORM\Column(nullable: true)]
    private ?float $prix = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdAnnonceLivraison(): ?ANNONCESLIVRAISONS
    {
        return $this->id_annonce_livraison;
    }

    public function setIdAnnonceLivraison(?ANNONCESLIVRAISONS $id_annonce_livraison): static
    {
        $this->id_annonce_livraison = $id_annonce_livraison;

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

    public function getIdLieuArriveeProposed(): ?LIEUXCONNU
    {
        return $this->id_lieu_arrivee_proposed;
    }

    public function setIdLieuArriveeProposed(?LIEUXCONNU $id_lieu_arrivee_proposed): static
    {
        $this->id_lieu_arrivee_proposed = $id_lieu_arrivee_proposed;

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

    public function getDateTimeArriveeProposed(): ?\DateTimeInterface
    {
        return $this->date_time_arrivee_proposed;
    }

    public function setDateTimeArriveeProposed(?\DateTimeInterface $date_time_arrivee_proposed): static
    {
        $this->date_time_arrivee_proposed = $date_time_arrivee_proposed;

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
