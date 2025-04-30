<?php

namespace App\Entity;

use App\Repository\COMPTERepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: COMPTERepository::class)]
class COMPTE
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(length: 255)]
    private ?string $prenom = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $date_naissance = null;

    #[ORM\Column(length: 255)]
    private ?string $passwd_hash = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $date_creation_compte = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $id_stripe = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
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

    public function getDateNaissance(): ?\DateTimeInterface
    {
        return $this->date_naissance;
    }

    public function setDateNaissance(\DateTimeInterface $date_naissance): static
    {
        $this->date_naissance = $date_naissance;

        return $this;
    }

    public function getPasswdHash(): ?string
    {
        return $this->passwd_hash;
    }

    public function setPasswdHash(string $passwd_hash): static
    {
        $this->passwd_hash = $passwd_hash;

        return $this;
    }

    public function getDateCreationCompte(): ?\DateTimeImmutable
    {
        return $this->date_creation_compte;
    }

    public function setDateCreationCompte(\DateTimeImmutable $date_creation_compte): static
    {
        $this->date_creation_compte = $date_creation_compte;

        return $this;
    }

    public function getIdStripe(): ?string
    {
        return $this->id_stripe;
    }

    public function setIdStripe(?string $id_stripe): static
    {
        $this->id_stripe = $id_stripe;

        return $this;
    }
}
