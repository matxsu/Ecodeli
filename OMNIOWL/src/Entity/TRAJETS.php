<?php

namespace App\Entity;

use App\Repository\TRAJETSRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TRAJETSRepository::class)]
class TRAJETS
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $date_heure_debut = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $duree_prevu = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $duree_totale = null;

    #[ORM\Column(nullable: true)]
    private ?float $note = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?LIVREUR $transporteur = null;

    #[ORM\OneToOne(inversedBy: 'Trajet', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?ANNONCESTRAJETS $annonce_trajet = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateHeureDebut(): ?\DateTimeInterface
    {
        return $this->date_heure_debut;
    }

    public function setDateHeureDebut(\DateTimeInterface $date_heure_debut): static
    {
        $this->date_heure_debut = $date_heure_debut;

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

    public function setDureeTotale(?\DateTimeInterface $duree_totale): static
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

    public function getTransporteur(): ?LIVREUR
    {
        return $this->transporteur;
    }

    public function setTransporteur(?LIVREUR $transporteur): static
    {
        $this->transporteur = $transporteur;

        return $this;
    }

    public function getAnnonceTrajet(): ?ANNONCESTRAJETS
    {
        return $this->annonce_trajet;
    }

    public function setAnnonceTrajet(ANNONCESTRAJETS $annonce_trajet): static
    {
        $this->annonce_trajet = $annonce_trajet;

        return $this;
    }
}
