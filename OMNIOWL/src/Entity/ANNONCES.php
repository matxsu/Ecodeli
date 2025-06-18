<?php

namespace App\Entity;

use App\Enum\StatutAnnonce;
use App\Repository\ANNONCESRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: ANNONCESRepository::class)]
class ANNONCES
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['annonce:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['annonce:read', 'annonce:write'])]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['annonce:read', 'annonce:write'])]
    private ?string $description = null;

    #[ORM\Column]
    #[Groups(['annonce:read', 'annonce:write'])]
    private ?float $prix = null;

    #[ORM\Column]
    #[Groups(['annonce:read'])]
    private ?\DateTimeImmutable $timestamp_upload = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['annonce:read', 'annonce:write'])]
    private ?\DateTimeInterface $date_heure_debut_intervalle = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['annonce:read', 'annonce:write'])]
    private ?\DateTimeInterface $date_heure_fin_intervalle = null;

    #[ORM\Column(type: Types::STRING, enumType: StatutAnnonce::class)]
    #[Groups(['annonce:read', 'annonce:write'])]
    private ?StatutAnnonce $statut = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['annonce:read', 'annonce:write'])]
    private ?COMPTE $auteur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['annonce:read', 'annonce:write'])]
    private ?LIEUXCONNU $lieu_depart_connu = null;

    #[ORM\OneToOne(mappedBy: 'annonce_parent', cascade: ['persist', 'remove'])]
    #[Groups(['annonce:read'])]
    private ?ANNONCESLIVRAISONS $AnnonceLivraison = null;

    #[ORM\OneToOne(mappedBy: 'annonce_parent', cascade: ['persist', 'remove'])]
    #[Groups(['annonce:read'])]
    private ?ANNONCESPRESTATAIRE $AnnoncePrestataire = null;

    #[ORM\OneToOne(mappedBy: 'annonce_parent', cascade: ['persist', 'remove'])]
    #[Groups(['annonce:read'])]
    private ?ANNONCESTRAJETS $AnnonceTrajet = null;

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

    public function getAnnonceLivraison(): ?ANNONCESLIVRAISONS
    {
        return $this->AnnonceLivraison;
    }

    public function setAnnonceLivraison(ANNONCESLIVRAISONS $AnnonceLivraison): static
    {
        // set the owning side of the relation if necessary
        if ($AnnonceLivraison->getAnnonceParent() !== $this) {
            $AnnonceLivraison->setAnnonceParent($this);
        }

        $this->AnnonceLivraison = $AnnonceLivraison;

        return $this;
    }

    public function getAnnoncePrestataire(): ?ANNONCESPRESTATAIRE
    {
        return $this->AnnoncePrestataire;
    }

    public function setAnnoncePrestataire(ANNONCESPRESTATAIRE $AnnoncePrestataire): static
    {
        // set the owning side of the relation if necessary
        if ($AnnoncePrestataire->getAnnonceParent() !== $this) {
            $AnnoncePrestataire->setAnnonceParent($this);
        }

        $this->AnnoncePrestataire = $AnnoncePrestataire;

        return $this;
    }

    public function getAnnonceTrajet(): ?ANNONCESTRAJETS
    {
        return $this->AnnonceTrajet;
    }

    public function setAnnonceTrajet(ANNONCESTRAJETS $AnnonceTrajet): static
    {
        // set the owning side of the relation if necessary
        if ($AnnonceTrajet->getAnnonceParent() !== $this) {
            $AnnonceTrajet->setAnnonceParent($this);
        }

        $this->AnnonceTrajet = $AnnonceTrajet;

        return $this;
    }
}
