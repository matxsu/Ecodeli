<?php

namespace App\Entity;

use App\Repository\ANNONCESLIVRAISONSRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ANNONCESLIVRAISONSRepository::class)]
class ANNONCESLIVRAISONS
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?LIEUXCONNU $lieu_arrivee = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?COLIS $colis = null;

    #[ORM\OneToOne(inversedBy: 'AnnonceLivraison', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?ANNONCES $annonce_parent = null;

    #[ORM\OneToOne(mappedBy: 'annonce_livraison', cascade: ['persist', 'remove'])]
    private ?LIVRAISONS $Livraison = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLieuArrivee(): ?LIEUXCONNU
    {
        return $this->lieu_arrivee;
    }

    public function setLieuArrivee(?LIEUXCONNU $lieu_arrivee): static
    {
        $this->lieu_arrivee = $lieu_arrivee;

        return $this;
    }

    public function getColis(): ?COLIS
    {
        return $this->colis;
    }

    public function setColis(?COLIS $colis): static
    {
        $this->colis = $colis;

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

    public function getLivraison(): ?LIVRAISONS
    {
        return $this->Livraison;
    }

    public function setLivraison(LIVRAISONS $Livraison): static
    {
        // set the owning side of the relation if necessary
        if ($Livraison->getAnnonceLivraison() !== $this) {
            $Livraison->setAnnonceLivraison($this);
        }

        $this->Livraison = $Livraison;

        return $this;
    }
}
