<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateReservation = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateMiseDeCote = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateExpirationRetrait = null;

    #[ORM\Column(length: 20)]
    private ?string $statut = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Adherent $adherent = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Edition $edition = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $siteRetrait = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    private ?Exemplaire $exemplaireAttribue = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateReservation(): ?\DateTimeImmutable
    {
        return $this->dateReservation;
    }

    public function setDateReservation(\DateTimeImmutable $dateReservation): static
    {
        $this->dateReservation = $dateReservation;

        return $this;
    }

    public function getDateMiseDeCote(): ?\DateTimeImmutable
    {
        return $this->dateMiseDeCote;
    }

    public function setDateMiseDeCote(?\DateTimeImmutable $dateMiseDeCote): static
    {
        $this->dateMiseDeCote = $dateMiseDeCote;

        return $this;
    }

    public function getDateExpirationRetrait(): ?\DateTimeImmutable
    {
        return $this->dateExpirationRetrait;
    }

    public function setDateExpirationRetrait(?\DateTimeImmutable $dateExpirationRetrait): static
    {
        $this->dateExpirationRetrait = $dateExpirationRetrait;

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

    public function getAdherent(): ?Adherent
    {
        return $this->adherent;
    }

    public function setAdherent(?Adherent $adherent): static
    {
        $this->adherent = $adherent;

        return $this;
    }

    public function getEdition(): ?Edition
    {
        return $this->edition;
    }

    public function setEdition(?Edition $edition): static
    {
        $this->edition = $edition;

        return $this;
    }

    public function getSiteRetrait(): ?Site
    {
        return $this->siteRetrait;
    }

    public function setSiteRetrait(?Site $siteRetrait): static
    {
        $this->siteRetrait = $siteRetrait;

        return $this;
    }

    public function getExemplaireAttribue(): ?Exemplaire
    {
        return $this->exemplaireAttribue;
    }

    public function setExemplaireAttribue(?Exemplaire $exemplaireAttribue): static
    {
        $this->exemplaireAttribue = $exemplaireAttribue;

        return $this;
    }
}
