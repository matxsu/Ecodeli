<?php

namespace App\Entity;

use App\Repository\COMPTERepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: COMPTERepository::class)]
class COMPTE implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    #[Groups(['user:read', 'user:write'])]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    #[Groups(['user:read', 'user:write'])]
    private ?string $nom = null;

    #[ORM\Column(length: 255)]
    #[Groups(['user:read', 'user:write'])]
    private ?string $prenom = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Groups(['user:read', 'user:write'])]
    private ?\DateTimeInterface $date_naissance = null;

    #[ORM\Column(length: 255)]
    #[Groups(['user:write'])]
    private ?string $passwd_hash = null;

    #[ORM\Column]
    #[Groups(['user:read'])]
    private ?\DateTimeImmutable $date_creation_compte = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $id_stripe = null;

    #[ORM\OneToOne(mappedBy: 'compte', cascade: ['persist', 'remove'])]
    #[Groups(['user:read'])]
    private ?PARTICULIER $particulier = null;

    #[ORM\OneToOne(mappedBy: 'compte', cascade: ['persist', 'remove'])]
    #[Groups(['user:read'])]
    private ?LIVREUR $livreur = null;

    #[ORM\OneToOne(mappedBy: 'compte', cascade: ['persist', 'remove'])]
    #[Groups(['user:read'])]
    private ?PRESTATAIRE $prestataire = null;

    #[ORM\OneToOne(mappedBy: 'compte', cascade: ['persist', 'remove'])]
    #[Groups(['user:read'])]
    private ?COMMERCANT $commercant = null;

    #[ORM\OneToOne(mappedBy: 'compte', cascade: ['persist', 'remove'])]
    #[Groups(['user:read'])]
    private ?ADMIN $admin = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getDateNaissance(): ?\DateTimeInterface
    {
        return $this->date_naissance;
    }

    public function setDateNaissance(\DateTimeInterface $date_naissance): static
    {
        $this->date_naissance = $date_naissance;

        return $this;
    }

    public function getPasswdHash(): ?string
    {
        return $this->passwd_hash;
    }

    public function setPasswdHash(string $passwd_hash): static
    {
        $this->passwd_hash = $passwd_hash;

        return $this;
    }

    public function getDateCreationCompte(): ?\DateTimeImmutable
    {
        return $this->date_creation_compte;
    }

    public function setDateCreationCompte(\DateTimeImmutable $date_creation_compte): static
    {
        $this->date_creation_compte = $date_creation_compte;

        return $this;
    }

    public function getIdStripe(): ?string
    {
        return $this->id_stripe;
    }

    public function setIdStripe(?string $id_stripe): static
    {
        $this->id_stripe = $id_stripe;

        return $this;
    }

    public function getParticulier(): ?PARTICULIER
    {
        return $this->particulier;
    }

    public function setParticulier(PARTICULIER $particulier): static
    {
        // set the owning side of the relation if necessary
        if ($particulier->getCompte() !== $this) {
            $particulier->setCompte($this);
        }

        $this->particulier = $particulier;

        return $this;
    }

    public function getLivreur(): ?LIVREUR
    {
        return $this->livreur;
    }

    public function setLivreur(LIVREUR $livreur): static
    {
        // set the owning side of the relation if necessary
        if ($livreur->getCompte() !== $this) {
            $livreur->setCompte($this);
        }

        $this->livreur = $livreur;

        return $this;
    }

    public function getPrestataire(): ?PRESTATAIRE
    {
        return $this->prestataire;
    }

    public function setPrestataire(PRESTATAIRE $prestataire): static
    {
        // set the owning side of the relation if necessary
        if ($prestataire->getCompte() !== $this) {
            $prestataire->setCompte($this);
        }

        $this->prestataire = $prestataire;

        return $this;
    }

    public function getCommercant(): ?COMMERCANT
    {
        return $this->commercant;
    }

    public function setCommercant(COMMERCANT $commercant): static
    {
        // set the owning side of the relation if necessary
        if ($commercant->getCompte() !== $this) {
            $commercant->setCompte($this);
        }

        $this->commercant = $commercant;

        return $this;
    }

    public function getAdmin(): ?ADMIN
    {
        return $this->admin;
    }

    public function setAdmin(ADMIN $admin): static
    {
        // set the owning side of the relation if necessary
        if ($admin->getCompte() !== $this) {
            $admin->setCompte($this);
        }

        $this->admin = $admin;

        return $this;
    }

    /**
     * Retourne les rôles de l'utilisateur
     *
     * @return array<string>
     */
    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];

        if ($this->getAdmin() !== null) {
            $roles[] = 'ROLE_ADMIN';
        }

        if ($this->getCommercant() !== null) {
            $roles[] = 'ROLE_COMMERCANT';
        }

        if ($this->getLivreur() !== null) {
            $roles[] = 'ROLE_LIVREUR';
        }

        if ($this->getPrestataire() !== null) {
            $roles[] = 'ROLE_PRESTATAIRE';
        }

        if ($this->getParticulier() !== null) {
            $roles[] = 'ROLE_PARTICULIER';
        }

        return array_unique($roles);
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // Si vous stockez des données temporaires sensibles, effacez-les ici
    }

    /**
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): string
    {
        return $this->passwd_hash;
    }

    public function setPassword(string $password): static
    {
        $this->passwd_hash = $password;

        return $this;
    }
}
