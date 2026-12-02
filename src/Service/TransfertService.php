<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Entity\Transfert;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;

class TransfertService
{
    public function __construct(
        private EntityManagerInterface $em
    ) {
    }

    /**
     * Marks a requested transfer as dispatched.
     */
    public function expedier(int $transfertId): Transfert
    {
        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($transfertId) {
            $transfert = $em->find(
                Transfert::class,
                $transfertId,
                LockMode::PESSIMISTIC_WRITE
            );

            if (!$transfert) {
                throw new RuntimeException('Transfert introuvable.');
            }

            if ($transfert->getStatut() !== 'DEMANDE') {
                throw new RuntimeException('Ce transfert ne peut pas être expédié.');
            }

            $exemplaire = $transfert->getExemplaire();

            if (!$exemplaire) {
                throw new RuntimeException('Aucun exemplaire associé à ce transfert.');
            }

            $em->lock($exemplaire, LockMode::PESSIMISTIC_WRITE);

            if ($exemplaire->getSite()?->getId() !== $transfert->getSiteSource()?->getId()) {
                throw new RuntimeException('L’exemplaire ne se trouve plus dans le site source.');
            }

            $transfert->setDateExpedition(new \DateTimeImmutable());
            $transfert->setStatut('EN_TRANSIT');

            $exemplaire->setStatut('EN_TRANSIT');

            return $transfert;
        });
    }

    /**
     * Marks a transfer as received at its destination.
     */
    public function recevoir(int $transfertId): Transfert
    {
        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($transfertId) {
            $transfert = $em->find(
                Transfert::class,
                $transfertId,
                LockMode::PESSIMISTIC_WRITE
            );

            if (!$transfert) {
                throw new RuntimeException('Transfert introuvable.');
            }

            if ($transfert->getStatut() !== 'EN_TRANSIT') {
                throw new RuntimeException('Ce transfert n’est pas en cours de transport.');
            }

            $exemplaire = $transfert->getExemplaire();

            if (!$exemplaire) {
                throw new RuntimeException('Aucun exemplaire associé à ce transfert.');
            }

            $siteDestination = $transfert->getSiteDestination();

            if (!$siteDestination) {
                throw new RuntimeException('Site de destination introuvable.');
            }

            $em->lock($exemplaire, LockMode::PESSIMISTIC_WRITE);

            $now = new \DateTimeImmutable();

            // Move the physical copy to the destination branch.
            $exemplaire->setSite($siteDestination);

            $reservation = $transfert->getReservationLiee();

            if ($reservation && $reservation->getStatut() === 'TRANSFERT_EN_COURS') {
                // The copy is now ready for the member to collect.
                $exemplaire->setStatut('RESERVE');

                $reservation->setStatut('PRETE_A_RETIRER');
                $reservation->setDateMiseDeCote($now);
                $reservation->setDateExpirationRetrait(
                    $now->modify('+72 hours')
                );
            } else {
                // No active reservation: the copy becomes available.
                $exemplaire->setStatut('DISPONIBLE');
            }

            $transfert->setDateReception($now);
            $transfert->setStatut('RECU');

            return $transfert;
        });
    }
}
