<?php

namespace App\Entity;

use App\Repository\LivraisonRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LivraisonRepository::class)]
class Livraison
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(length: 255)]
    private ?string $prenom = null;

    #[ORM\Column(length: 20)]
    private ?string $telephone = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $adresseLivraison = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pointRelais = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $instructionsClient = null;

    #[ORM\Column(length: 50)]
    private ?string $typeColis = null;

    #[ORM\Column]
    private ?float $poidsColis = null;

    #[ORM\Column(length: 255)]
    private ?string $nomExpediteur = null;

    #[ORM\Column(length: 255)]
    private ?string $prenomExpediteur = null;

    #[ORM\Column(length: 20)]
    private ?string $telephoneExpediteur = null;

    #[ORM\Column(length: 255)]
    private ?string $adresseExpediteur = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $instructionsExpediteur = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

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

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;
        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(string $telephone): static
    {
        $this->telephone = $telephone;
        return $this;
    }

    public function getAdresseLivraison(): ?string
    {
        return $this->adresseLivraison;
    }

    public function setAdresseLivraison(?string $adresseLivraison): static
    {
        $this->adresseLivraison = $adresseLivraison;
        return $this;
    }

    public function getPointRelais(): ?string
    {
        return $this->pointRelais;
    }

    public function setPointRelais(?string $pointRelais): static
    {
        $this->pointRelais = $pointRelais;
        return $this;
    }

    public function getInstructionsClient(): ?string
    {
        return $this->instructionsClient;
    }

    public function setInstructionsClient(?string $instructionsClient): static
    {
        $this->instructionsClient = $instructionsClient;
        return $this;
    }

    public function getTypeColis(): ?string
    {
        return $this->typeColis;
    }

    public function setTypeColis(string $typeColis): static
    {
        $this->typeColis = $typeColis;
        return $this;
    }

    public function getPoidsColis(): ?float
    {
        return $this->poidsColis;
    }

    public function setPoidsColis(float $poidsColis): static
    {
        $this->poidsColis = $poidsColis;
        return $this;
    }

    public function getNomExpediteur(): ?string
    {
        return $this->nomExpediteur;
    }

    public function setNomExpediteur(string $nomExpediteur): static
    {
        $this->nomExpediteur = $nomExpediteur;
        return $this;
    }

    public function getPrenomExpediteur(): ?string
    {
        return $this->prenomExpediteur;
    }

    public function setPrenomExpediteur(string $prenomExpediteur): static
    {
        $this->prenomExpediteur = $prenomExpediteur;
        return $this;
    }

    public function getTelephoneExpediteur(): ?string
    {
        return $this->telephoneExpediteur;
    }

    public function setTelephoneExpediteur(string $telephoneExpediteur): static
    {
        $this->telephoneExpediteur = $telephoneExpediteur;
        return $this;
    }

    public function getAdresseExpediteur(): ?string
    {
        return $this->adresseExpediteur;
    }

    public function setAdresseExpediteur(string $adresseExpediteur): static
    {
        $this->adresseExpediteur = $adresseExpediteur;
        return $this;
    }

    public function getInstructionsExpediteur(): ?string
    {
        return $this->instructionsExpediteur;
    }

    public function setInstructionsExpediteur(?string $instructionsExpediteur): static
    {
        $this->instructionsExpediteur = $instructionsExpediteur;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }
} 