<?php

namespace App\Entity;

use App\Enum\StatutAnnonce;
use App\Repository\ANNONCESRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ANNONCESRepository::class)]
class ANNONCES
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?float $prix = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $timestamp_upload = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $date_heure_debut_intervalle = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_heure_fin_intervalle = null;

    #[ORM\Column(type: Types::STRING, enumType: StatutAnnonce::class)]
    private ?StatutAnnonce $statut = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?COMPTE $auteur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?LIEUXCONNU $lieu_depart_connu = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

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

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): static
    {
        $this->prix = $prix;

        return $this;
    }

    public function getTimestampUpload(): ?\DateTimeImmutable
    {
        return $this->timestamp_upload;
    }

    public function setTimestampUpload(\DateTimeImmutable $timestamp_upload): static
    {
        $this->timestamp_upload = $timestamp_upload;

        return $this;
    }

    public function getDateHeureDebutIntervalle(): ?\DateTimeInterface
    {
        return $this->date_heure_debut_intervalle;
    }

    public function setDateHeureDebutIntervalle(\DateTimeInterface $date_heure_debut_intervalle): static
    {
        $this->date_heure_debut_intervalle = $date_heure_debut_intervalle;

        return $this;
    }

    public function getDateHeureFinIntervalle(): ?\DateTimeInterface
    {
        return $this->date_heure_fin_intervalle;
    }

    public function setDateHeureFinIntervalle(?\DateTimeInterface $date_heure_fin_intervalle): static
    {
        $this->date_heure_fin_intervalle = $date_heure_fin_intervalle;

        return $this;
    }

    public function getStatut(): ?StatutAnnonce
    {
        return $this->statut;
    }

    public function setStatut(StatutAnnonce $statut): self
    {
        $this->statut = $statut;

        return $this;
    }

    public function getAuteur(): ?COMPTE
    {
        return $this->auteur;
    }

    public function setAuteur(?COMPTE $auteur): static
    {
        $this->auteur = $auteur;

        return $this;
    }

    public function getLieuDepartConnu(): ?LIEUXCONNU
    {
        return $this->lieu_depart_connu;
    }

    public function setLieuDepartConnu(?LIEUXCONNU $lieu_depart_connu): static
    {
        $this->lieu_depart_connu = $lieu_depart_connu;

        return $this;
    }
}
