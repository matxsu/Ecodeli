<?php

namespace App\Entity;

use App\Repository\ADMINRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ADMINRepository::class)]
class ADMIN
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'admin', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?COMPTE $compte = null;

    public function getId(): ?int
    {
        return $this->id;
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
