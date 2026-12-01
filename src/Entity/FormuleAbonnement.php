<?php

namespace App\Entity;

use App\Repository\FormuleAbonnementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FormuleAbonnementRepository::class)]
class FormuleAbonnement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $nom = null;

    #[ORM\Column]
    private ?int $maxEmpruntsSimultanes = null;

    #[ORM\Column]
    private ?int $dureeEmpruntJours = null;

    /**
     * @var Collection<int, Abonnement>
     */
    #[ORM\OneToMany(targetEntity: Abonnement::class, mappedBy: 'formule')]
    private Collection $abonnements;

    public function __construct()
    {
        $this->abonnements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getMaxEmpruntsSimultanes(): ?int
    {
        return $this->maxEmpruntsSimultanes;
    }

    public function setMaxEmpruntsSimultanes(int $maxEmpruntsSimultanes): static
    {
        $this->maxEmpruntsSimultanes = $maxEmpruntsSimultanes;

        return $this;
    }

    public function getDureeEmpruntJours(): ?int
    {
        return $this->dureeEmpruntJours;
    }

    public function setDureeEmpruntJours(int $dureeEmpruntJours): static
    {
        $this->dureeEmpruntJours = $dureeEmpruntJours;

        return $this;
    }

    /**
     * @return Collection<int, Abonnement>
     */
    public function getAbonnements(): Collection
    {
        return $this->abonnements;
    }

    public function addAbonnement(Abonnement $abonnement): static
    {
        if (!$this->abonnements->contains($abonnement)) {
            $this->abonnements->add($abonnement);
            $abonnement->setFormule($this);
        }

        return $this;
    }

    public function removeAbonnement(Abonnement $abonnement): static
    {
        if ($this->abonnements->removeElement($abonnement)) {
            // set the owning side to null (unless already changed)
            if ($abonnement->getFormule() === $this) {
                $abonnement->setFormule(null);
            }
        }

        return $this;
    }
}
