<?php

namespace App\Entity;

use App\Repository\BANNISSEMENTRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BANNISSEMENTRepository::class)]
class BANNISSEMENT
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $timestamp = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $commentaire = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?COMPTE $compte = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?MOTIFBAN $motif = null;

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

    public function getCompte(): ?COMPTE
    {
        return $this->compte;
    }

    public function setCompte(?COMPTE $compte): static
    {
        $this->compte = $compte;

        return $this;
    }

    public function getMotif(): ?MOTIFBAN
    {
        return $this->motif;
    }

    public function setMotif(?MOTIFBAN $motif): static
    {
        $this->motif = $motif;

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
