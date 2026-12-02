<?php

namespace App\Entity;

use App\Repository\InscriptionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: InscriptionRepository::class)]
class Inscription
{
    // Les 2 valeurs possibles du statut
    public const STATUT_CONFIRME = 'CONFIRME';
    public const STATUT_ANNULE = 'ANNULE';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 255)]
    #[ORM\Column(length: 255)]
    private ?string $nomParticipant = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateInscription = null;

    #[ORM\Column(length: 20)]
    private ?string $statut = self::STATUT_CONFIRME; // confirmée par défaut

    #[ORM\ManyToOne(inversedBy: 'inscriptions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Evenement $evenement = null;

    #[Assert\NotBlank(message: "L'e-mail est obligatoire.")]
    #[Assert\Email(message: "L'adresse e-mail n'est pas valide.")]
    #[Assert\Length(max: 255)]
    #[ORM\Column(length: 255)]
    private ?string $emailParticipant = null;

    // Jeton secret envoyé par e-mail (lien "Mon billet") : le participant peut consulter
    // et annuler SON inscription sans compte ni mot de passe.
    #[ORM\Column(length: 32, unique: true, nullable: true)]
    private ?string $token = null;

    public function __construct()
    {
        $this->token = bin2hex(random_bytes(16));   // 32 caractères aléatoires, impossible à deviner
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    /**
     * Numéro de billet lisible, ex : EP-00012
     */
    public function getNumeroBillet(): string
    {
        return 'EP-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomParticipant(): ?string
    {
        return $this->nomParticipant;
    }

    public function setNomParticipant(?string $nomParticipant): static
    {
        $this->nomParticipant = $nomParticipant;

        return $this;
    }

    public function getDateInscription(): ?\DateTimeImmutable
    {
        return $this->dateInscription;
    }

    public function setDateInscription(\DateTimeImmutable $dateInscription): static
    {
        $this->dateInscription = $dateInscription;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getEvenement(): ?Evenement
    {
        return $this->evenement;
    }

    public function setEvenement(?Evenement $evenement): static
    {
        $this->evenement = $evenement;

        return $this;
    }

    public function getEmailParticipant(): ?string
    {
        return $this->emailParticipant;
    }

    public function setEmailParticipant(?string $emailParticipant): static
    {
        $this->emailParticipant = $emailParticipant;

        return $this;
    }
}
