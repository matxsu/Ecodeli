<?php

namespace App\Entity;

use App\Repository\LIVRAISONSRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: LIVRAISONSRepository::class)]
class LIVRAISONS
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['livraison:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['livraison:read', 'livraison:write'])]
    private ?\DateTimeInterface $heure_depart_reel = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    #[Groups(['livraison:read', 'livraison:write'])]
    private ?\DateTimeInterface $duree_prevu = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    #[Groups(['livraison:read', 'livraison:write'])]
    private ?\DateTimeInterface $duree_totale = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['livraison:read', 'livraison:write'])]
    private ?float $note = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['livraison:read', 'livraison:write'])]
    private ?string $commentaire = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['livraison:read', 'livraison:write'])]
    private ?LIVREUR $livreur = null;

    #[ORM\OneToOne(inversedBy: 'Livraison', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['livraison:read', 'livraison:write'])]
    private ?ANNONCESLIVRAISONS $annonce_livraison = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHeureDepartReel(): ?\DateTimeInterface
    {
        return $this->heure_depart_reel;
    }

    public function setHeureDepartReel(?\DateTimeInterface $heure_depart_reel): static
    {
        $this->heure_depart_reel = $heure_depart_reel;

        return $this;
    }

    public function getDureePrevu(): ?\DateTimeInterface
    {
        return $this->duree_prevu;
    }

    public function setDureePrevu(?\DateTimeInterface $duree_prevu): static
    {
        $this->duree_prevu = $duree_prevu;

        return $this;
    }

    public function getDureeTotale(): ?\DateTimeInterface
    {
        return $this->duree_totale;
    }

    public function setDureeTotale(\DateTimeInterface $duree_totale): static
    {
        $this->duree_totale = $duree_totale;

        return $this;
    }

    public function getNote(): ?float
    {
        return $this->note;
    }

    public function setNote(?float $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): static
    {
        $this->commentaire = $commentaire;

        return $this;
    }

    public function getLivreur(): ?LIVREUR
    {
        return $this->livreur;
    }

    public function setLivreur(?LIVREUR $livreur): static
    {
        $this->livreur = $livreur;

        return $this;
    }

    public function getAnnonceLivraison(): ?ANNONCESLIVRAISONS
    {
        return $this->annonce_livraison;
    }

    public function setAnnonceLivraison(ANNONCESLIVRAISONS $annonce_livraison): static
    {
        $this->annonce_livraison = $annonce_livraison;

        return $this;
    }
}
