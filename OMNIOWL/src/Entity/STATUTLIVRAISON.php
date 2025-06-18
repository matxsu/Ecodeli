<?php

namespace App\Entity;

use App\Repository\STATUTLIVRAISONRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: STATUTLIVRAISONRepository::class)]
class STATUTLIVRAISON
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $timestamp_fin_statut = null;

    #[ORM\Column(length: 255)]
    private ?string $message = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?LIVRAISONS $livraison_parent = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?LIEUXCONNU $next_hop = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTimestampFinStatut(): ?\DateTimeInterface
    {
        return $this->timestamp_fin_statut;
    }

    public function setTimestampFinStatut(?\DateTimeInterface $timestamp_fin_statut): static
    {
        $this->timestamp_fin_statut = $timestamp_fin_statut;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function getLivraisonParent(): ?LIVRAISONS
    {
        return $this->livraison_parent;
    }

    public function setLivraisonParent(?LIVRAISONS $livraison_parent): static
    {
        $this->livraison_parent = $livraison_parent;

        return $this;
    }

    public function getNextHop(): ?LIEUXCONNU
    {
        return $this->next_hop;
    }

    public function setNextHop(?LIEUXCONNU $next_hop): static
    {
        $this->next_hop = $next_hop;

        return $this;
    }
}
