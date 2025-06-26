<?php

namespace App\Entity;

use App\Repository\PARTICULIERRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PARTICULIERRepository::class)]
class PARTICULIER
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $ville_habituelle = null;

    #[ORM\Column(length: 5, nullable: true)]
    private ?string $code_postal = null;

    #[ORM\OneToOne(inversedBy: 'particulier', cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?COMPTE $compte = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $status = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVilleHabituelle(): ?string
    {
        return $this->ville_habituelle;
    }

    public function setVilleHabituelle(?string $ville_habituelle): static
    {
        $this->ville_habituelle = $ville_habituelle;

        return $this;
    }

    public function getCodePostal(): ?string
    {
        return $this->code_postal;
    }

    public function setCodePostal(?string $code_postal): static
    {
        $this->code_postal = $code_postal;

        return $this;
    }

    public function getCompte(): ?COMPTE
    {
        return $this->compte;
    }

    public function setCompte(COMPTE $compte): static
    {
        $this->compte = $compte;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): static
    {
        $this->status = $status;

        return $this;
    }
}
