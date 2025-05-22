<?php

namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
class Order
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

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $pointRelais = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private array $disponibilites = [];

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $instructionsClient = null;

    #[ORM\Column(length: 3)]
    private ?string $typeColis = null;

    #[ORM\Column(length: 10)]
    private ?string $poidsColis = null;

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

    // Getters and Setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;
        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): self
    {
        $this->prenom = $prenom;
        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(string $telephone): self
    {
        $this->telephone = $telephone;
        return $this;
    }

    public function getAdresseLivraison(): ?string
    {
        return $this->adresseLivraison;
    }

    public function setAdresseLivraison(?string $adresseLivraison): self
    {
        $this->adresseLivraison = $adresseLivraison;
        return $this;
    }

    public function getPointRelais(): ?string
    {
        return $this->pointRelais;
    }

    public function setPointRelais(?string $pointRelais): self
    {
        $this->pointRelais = $pointRelais;
        return $this;
    }

    public function getDisponibilites(): array
    {
        return $this->disponibilites;
    }

    public function setDisponibilites(?array $disponibilites): self
    {
        $this->disponibilites = $disponibilites ?? [];
        return $this;
    }

    public function getInstructionsClient(): ?string
    {
        return $this->instructionsClient;
    }

    public function setInstructionsClient(?string $instructionsClient): self
    {
        $this->instructionsClient = $instructionsClient;
        return $this;
    }

    public function getTypeColis(): ?string
    {
        return $this->typeColis;
    }

    public function setTypeColis(string $typeColis): self
    {
        $this->typeColis = $typeColis;
        return $this;
    }

    public function getPoidsColis(): ?string
    {
        return $this->poidsColis;
    }

    public function setPoidsColis(string $poidsColis): self
    {
        $this->poidsColis = $poidsColis;
        return $this;
    }

    public function getNomExpediteur(): ?string
    {
        return $this->nomExpediteur;
    }

    public function setNomExpediteur(string $nomExpediteur): self
    {
        $this->nomExpediteur = $nomExpediteur;
        return $this;
    }

    public function getPrenomExpediteur(): ?string
    {
        return $this->prenomExpediteur;
    }

    public function setPrenomExpediteur(string $prenomExpediteur): self
    {
        $this->prenomExpediteur = $prenomExpediteur;
        return $this;
    }

    public function getTelephoneExpediteur(): ?string
    {
        return $this->telephoneExpediteur;
    }

    public function setTelephoneExpediteur(string $telephoneExpediteur): self
    {
        $this->telephoneExpediteur = $telephoneExpediteur;
        return $this;
    }

    public function getAdresseExpediteur(): ?string
    {
        return $this->adresseExpediteur;
    }

    public function setAdresseExpediteur(string $adresseExpediteur): self
    {
        $this->adresseExpediteur = $adresseExpediteur;
        return $this;
    }

    public function getInstructionsExpediteur(): ?string
    {
        return $this->instructionsExpediteur;
    }

    public function setInstructionsExpediteur(?string $instructionsExpediteur): self
    {
        $this->instructionsExpediteur = $instructionsExpediteur;
        return $this;
    }
} 