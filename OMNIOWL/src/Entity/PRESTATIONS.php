<?php

namespace App\Entity;

use App\Repository\PRESTATIONSRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PRESTATIONSRepository::class)]
class PRESTATIONS
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?float $note = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $date_heure_rdv = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $duree_prevu = null;

    #[ORM\OneToOne(inversedBy: 'Prestation', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?ANNONCESPRESTATAIRE $annonce_prestation_parent = null;

    #[ORM\ManyToOne]
    private ?PRESTATAIRE $id_prestataire = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getDateHeureRdv(): ?\DateTimeInterface
    {
        return $this->date_heure_rdv;
    }

    public function setDateHeureRdv(\DateTimeInterface $date_heure_rdv): static
    {
        $this->date_heure_rdv = $date_heure_rdv;

        return $this;
    }

    public function getDureePrevu(): ?\DateTimeInterface
    {
        return $this->duree_prevu;
    }

    public function setDureePrevu(\DateTimeInterface $duree_prevu): static
    {
        $this->duree_prevu = $duree_prevu;

        return $this;
    }

    public function getAnnoncePrestationParent(): ?ANNONCESPRESTATAIRE
    {
        return $this->annonce_prestation_parent;
    }

    public function setAnnoncePrestationParent(ANNONCESPRESTATAIRE $annonce_prestation_parent): static
    {
        $this->annonce_prestation_parent = $annonce_prestation_parent;

        return $this;
    }

    public function getIdPrestataire(): ?PRESTATAIRE
    {
        return $this->id_prestataire;
    }

    public function setIdPrestataire(?PRESTATAIRE $id_prestataire): static
    {
        $this->id_prestataire = $id_prestataire;

        return $this;
    }
}
