<?php

namespace App\Entity;

use App\Repository\ANNONCESPRESTATAIRERepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ANNONCESPRESTATAIRERepository::class)]
class ANNONCESPRESTATAIRE
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?TYPESPRESTATION $type_presta = null;

    #[ORM\OneToOne(inversedBy: 'AnnoncePrestataire', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?ANNONCES $annonce_parent = null;

    #[ORM\OneToOne(mappedBy: 'annonce_prestation_parent', cascade: ['persist', 'remove'])]
    private ?PRESTATIONS $Prestation = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTypePresta(): ?TYPESPRESTATION
    {
        return $this->type_presta;
    }

    public function setTypePresta(?TYPESPRESTATION $type_presta): static
    {
        $this->type_presta = $type_presta;

        return $this;
    }

    public function getAnnonceParent(): ?ANNONCES
    {
        return $this->annonce_parent;
    }

    public function setAnnonceParent(ANNONCES $annonce_parent): static
    {
        $this->annonce_parent = $annonce_parent;

        return $this;
    }

    public function getPrestation(): ?PRESTATIONS
    {
        return $this->Prestation;
    }

    public function setPrestation(PRESTATIONS $Prestation): static
    {
        // set the owning side of the relation if necessary
        if ($Prestation->getAnnoncePrestationParent() !== $this) {
            $Prestation->setAnnoncePrestationParent($this);
        }

        $this->Prestation = $Prestation;

        return $this;
    }
}
