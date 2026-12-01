<?php

namespace App\Entity;

use App\Repository\FormuleAbonnementRepository;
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
}
