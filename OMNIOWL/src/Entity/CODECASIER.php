<?php

namespace App\Entity;

use App\Repository\CODECASIERRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CODECASIERRepository::class)]
class CODECASIER
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 6)]
    private ?string $code_client = null;

    #[ORM\Column(length: 6)]
    private ?string $code_livreur = null;

    #[ORM\Column(length: 6)]
    private ?string $code_admin = null;

    #[ORM\Column]
    private ?bool $actif = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?CASIER $casier = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?STATUTLIVRAISON $statut = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCodeClient(): ?string
    {
        return $this->code_client;
    }

    public function setCodeClient(string $code_client): static
    {
        $this->code_client = $code_client;

        return $this;
    }

    public function getCodeLivreur(): ?string
    {
        return $this->code_livreur;
    }

    public function setCodeLivreur(string $code_livreur): static
    {
        $this->code_livreur = $code_livreur;

        return $this;
    }

    public function getCodeAdmin(): ?string
    {
        return $this->code_admin;
    }

    public function setCodeAdmin(string $code_admin): static
    {
        $this->code_admin = $code_admin;

        return $this;
    }

    public function isActif(): ?bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    public function getCasier(): ?CASIER
    {
        return $this->casier;
    }

    public function setCasier(?CASIER $casier): static
    {
        $this->casier = $casier;

        return $this;
    }

    public function getStatut(): ?STATUTLIVRAISON
    {
        return $this->statut;
    }

    public function setStatut(?STATUTLIVRAISON $statut): static
    {
        $this->statut = $statut;

        return $this;
    }
}
