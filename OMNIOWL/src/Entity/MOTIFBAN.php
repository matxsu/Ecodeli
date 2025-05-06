<?php

namespace App\Entity;

use App\Repository\MOTIFBANRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MOTIFBANRepository::class)]
class MOTIFBAN
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $ddescription = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getDdescription(): ?string
    {
        return $this->ddescription;
    }

    public function setDdescription(string $ddescription): static
    {
        $this->ddescription = $ddescription;

        return $this;
    }
}
