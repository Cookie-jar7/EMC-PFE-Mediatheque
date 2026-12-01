<?php

namespace App\Entity;

use App\Repository\TransfertRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TransfertRepository::class)]
class Transfert
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateDemande = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateExpedition = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateReception = null;

    #[ORM\Column(length: 20)]
    private ?string $statut = null;

    #[ORM\ManyToOne(inversedBy: 'transferts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Exemplaire $exemplaire = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $siteSource = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $siteDestination = null;

    #[ORM\ManyToOne]
    private ?Reservation $reservationLiee = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateDemande(): ?\DateTimeImmutable
    {
        return $this->dateDemande;
    }

    public function setDateDemande(\DateTimeImmutable $dateDemande): static
    {
        $this->dateDemande = $dateDemande;

        return $this;
    }

    public function getDateExpedition(): ?\DateTimeImmutable
    {
        return $this->dateExpedition;
    }

    public function setDateExpedition(?\DateTimeImmutable $dateExpedition): static
    {
        $this->dateExpedition = $dateExpedition;

        return $this;
    }

    public function getDateReception(): ?\DateTimeImmutable
    {
        return $this->dateReception;
    }

    public function setDateReception(?\DateTimeImmutable $dateReception): static
    {
        $this->dateReception = $dateReception;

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

    public function getExemplaire(): ?Exemplaire
    {
        return $this->exemplaire;
    }

    public function setExemplaire(?Exemplaire $exemplaire): static
    {
        $this->exemplaire = $exemplaire;

        return $this;
    }

    public function getSiteSource(): ?Site
    {
        return $this->siteSource;
    }

    public function setSiteSource(?Site $siteSource): static
    {
        $this->siteSource = $siteSource;

        return $this;
    }

    public function getSiteDestination(): ?Site
    {
        return $this->siteDestination;
    }

    public function setSiteDestination(?Site $siteDestination): static
    {
        $this->siteDestination = $siteDestination;

        return $this;
    }

    public function getReservationLiee(): ?Reservation
    {
        return $this->reservationLiee;
    }

    public function setReservationLiee(?Reservation $reservationLiee): static
    {
        $this->reservationLiee = $reservationLiee;

        return $this;
    }
}
