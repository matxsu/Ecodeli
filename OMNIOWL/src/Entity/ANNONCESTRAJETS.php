<?php

namespace App\Entity;

use App\Repository\ANNONCESTRAJETSRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ANNONCESTRAJETSRepository::class)]
class ANNONCESTRAJETS
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $nombre_passager = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?LIEUXCONNU $lieu_destination = null;

    #[ORM\OneToOne(inversedBy: 'AnnonceTrajet', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?ANNONCES $annonce_parent = null;

    #[ORM\OneToOne(mappedBy: 'annonce_trajet', cascade: ['persist', 'remove'])]
    private ?TRAJETS $Trajet = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNombrePassager(): ?int
    {
        return $this->nombre_passager;
    }

    public function setNombrePassager(int $nombre_passager): static
    {
        $this->nombre_passager = $nombre_passager;

        return $this;
    }

    public function getLieuDestination(): ?LIEUXCONNU
    {
        return $this->lieu_destination;
    }

    public function setLieuDestination(?LIEUXCONNU $lieu_destination): static
    {
        $this->lieu_destination = $lieu_destination;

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

    public function getTrajet(): ?TRAJETS
    {
        return $this->Trajet;
    }

    public function setTrajet(TRAJETS $Trajet): static
    {
        // set the owning side of the relation if necessary
        if ($Trajet->getAnnonceTrajet() !== $this) {
            $Trajet->setAnnonceTrajet($this);
        }

        $this->Trajet = $Trajet;

        return $this;
    }
}
