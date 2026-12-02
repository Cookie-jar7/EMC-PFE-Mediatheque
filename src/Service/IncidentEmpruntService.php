<?php

namespace App\Service;

use App\Entity\Emprunt;
use App\Entity\Exemplaire;
use App\Entity\Penalite;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class IncidentEmpruntService
{
    // Example amounts for the project, adjustable according to library policy.
    private const PENALITE_ABIME = '50.00';
    private const PENALITE_PERDU = '300.00';

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Register a damaged copy returned by a member.
     */
    public function signalerDommage(int $empruntId): Emprunt
    {
        return $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($empruntId): Emprunt {

                $emprunt = $em->find(
                    Emprunt::class,
                    $empruntId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$emprunt || $emprunt->getStatut() !== 'EN_COURS') {
                    throw new \DomainException('Prêt introuvable ou déjà terminé.');
                }

                $exemplaire = $em->find(
                    Exemplaire::class,
                    $emprunt->getExemplaire()->getId(),
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$exemplaire) {
                    throw new \DomainException('Exemplaire introuvable.');
                }

                $now = new \DateTimeImmutable();

                // The copy has physically been returned, but is damaged.
                $emprunt
                    ->setDateRetourEffective($now)
                    ->setStatut('ABIME');

                $exemplaire
                    ->setStatut('ABIME')
                    ->setEtatPhysique('ABIME');

                $penalite = (new Penalite())
                    ->setMotif('ABIME')
                    ->setMontant(self::PENALITE_ABIME)
                    ->setDateCreation($now);

                $emprunt->addPenalite($penalite);
                $em->persist($penalite);

                return $emprunt;
            }
        );
    }

    /**
     * Register a lost copy.
     */
    public function signalerPerte(int $empruntId): Emprunt
    {
        return $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($empruntId): Emprunt {

                $emprunt = $em->find(
                    Emprunt::class,
                    $empruntId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$emprunt || $emprunt->getStatut() !== 'EN_COURS') {
                    throw new \DomainException('Prêt introuvable ou déjà terminé.');
                }

                $exemplaire = $em->find(
                    Exemplaire::class,
                    $emprunt->getExemplaire()->getId(),
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$exemplaire) {
                    throw new \DomainException('Exemplaire introuvable.');
                }

                $now = new \DateTimeImmutable();

                // The copy was lost, so it cannot be returned normally.
                $emprunt->setStatut('PERDU');
                $exemplaire->setStatut('PERDU');

                $penalite = (new Penalite())
                    ->setMotif('PERDU')
                    ->setMontant(self::PENALITE_PERDU)
                    ->setDateCreation($now);

                $emprunt->addPenalite($penalite);
                $em->persist($penalite);

                return $emprunt;
            }
        );
    }
}
