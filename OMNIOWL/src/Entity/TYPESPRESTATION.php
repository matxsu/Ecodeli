<?php

namespace App\Entity;

use App\Repository\TYPESPRESTATIONRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TYPESPRESTATIONRepository::class)]
class TYPESPRESTATION
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $description = null;

    #[ORM\ManyToOne]
    private ?COMPTE $compte_submit = null;

    #[ORM\ManyToOne]
    private ?PARTICULIER $id_createur_particulier = null;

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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCompteSubmit(): ?COMPTE
    {
        return $this->compte_submit;
    }

    public function setCompteSubmit(?COMPTE $compte_submit): static
    {
        $this->compte_submit = $compte_submit;

        return $this;
    }

    public function getIdCreateurParticulier(): ?PARTICULIER
    {
        return $this->id_createur_particulier;
    }

    public function setIdCreateurParticulier(?PARTICULIER $id_createur_particulier): static
    {
        $this->id_createur_particulier = $id_createur_particulier;

        return $this;
    }
}
