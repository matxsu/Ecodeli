<?php

namespace App\Entity;

use App\Enum\TypeContrat;
use App\Repository\CONTRATSRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CONTRATSRepository::class)]
class CONTRATS
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $date_debut_contrat = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $date_fin_contrat = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?COMPTE $compte = null;

    #[ORM\Column(type: Types::STRING, enumType: TypeContrat::class)]
    private ?TypeContrat $type_contrat = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateDebutContrat(): ?\DateTimeInterface
    {
        return $this->date_debut_contrat;
    }

    public function setDateDebutContrat(\DateTimeInterface $date_debut_contrat): static
    {
        $this->date_debut_contrat = $date_debut_contrat;

        return $this;
    }

    public function getDateFinContrat(): ?\DateTimeInterface
    {
        return $this->date_fin_contrat;
    }

    public function setDateFinContrat(\DateTimeInterface $date_fin_contrat): static
    {
        $this->date_fin_contrat = $date_fin_contrat;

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

    public function getTypeContrat(): ?TypeContrat
    {
        return $this->type_contrat;
    }

    public function setTypeContrat(TypeContrat $type_contrat): self
    {
        $this->type_contrat = $type_contrat;

        return $this;
    }
}
