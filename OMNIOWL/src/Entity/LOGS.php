<?php

namespace App\Entity;

use App\Repository\LOGSRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LOGSRepository::class)]
class LOGS
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $timestamp = null;

    #[ORM\Column(length: 255)]
    private ?string $description_action = null;

    #[ORM\Column(length: 50)]
    private ?string $action_type = null; // CREATE, UPDATE, DELETE

    #[ORM\Column(length: 100)]
    private ?string $entity_type = null; // USERS, ANNONCES, LIVRAISONS, etc.

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $entity_id = null; // ID de l'entité modifiée

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $old_data = null; // Données avant modification

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $new_data = null; // Données après modification

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ip_address = null; // IP de l'utilisateur

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $user_agent = null; // User Agent

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?COMPTE $compte = null;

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

    public function getDescriptionAction(): ?string
    {
        return $this->description_action;
    }

    public function setDescriptionAction(string $description_action): static
    {
        $this->description_action = $description_action;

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

    public function getActionType(): ?string
    {
        return $this->action_type;
    }

    public function setActionType(string $action_type): static
    {
        $this->action_type = $action_type;
        return $this;
    }

    public function getEntityType(): ?string
    {
        return $this->entity_type;
    }

    public function setEntityType(string $entity_type): static
    {
        $this->entity_type = $entity_type;
        return $this;
    }

    public function getEntityId(): ?int
    {
        return $this->entity_id;
    }

    public function setEntityId(?int $entity_id): static
    {
        $this->entity_id = $entity_id;
        return $this;
    }

    public function getOlddata(): ?array
    {
        return $this->old_data;
    }

    public function setOldData(?array $old_data): static
    {
        $this->old_data = $old_data;
        return $this;
    }

    public function getNewData(): ?array
    {
        return $this->new_data;
    }

    public function setNewData(?array $new_data): static
    {
        $this->new_data = $new_data;
        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ip_address;
    }

    public function setIpAddress(?string $ip_address): static
    {
        $this->ip_address = $ip_address;
        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->user_agent;
    }

    public function setUserAgent(?string $user_agent): static
    {
        $this->user_agent = $user_agent;
        return $this;
    }
}
