<?php

namespace App\Entity;

use App\Repository\PRESTATAIRERepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PRESTATAIRERepository::class)]
class PRESTATAIRE
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?float $note_moyenne = null;

    #[ORM\OneToOne(inversedBy: 'prestataire', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?COMPTE $compte = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNoteMoyenne(): ?float
    {
        return $this->note_moyenne;
    }

    public function setNoteMoyenne(?float $note_moyenne): static
    {
        $this->note_moyenne = $note_moyenne;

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
}
