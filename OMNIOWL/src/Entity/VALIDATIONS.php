<?php

namespace App\Entity;

use App\Repository\VALIDATIONSRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VALIDATIONSRepository::class)]
class VALIDATIONS
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $timestamp = null;

    #[ORM\Column(length: 255)]
    private ?string $commentaire = null;

    #[ORM\Column]
    private ?bool $active = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?COMPTE $compte = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?ADMIN $admin = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(string $commentaire): static
    {
        $this->commentaire = $commentaire;

        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;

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

    public function getAdmin(): ?ADMIN
    {
        return $this->admin;
    }

    public function setAdmin(?ADMIN $admin): static
    {
        $this->admin = $admin;

        return $this;
    }
}
