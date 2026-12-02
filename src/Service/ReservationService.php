<?php

namespace App\Service;

use App\Entity\Abonnement;
use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use Doctrine\ORM\EntityManagerInterface;

class ReservationService
{
    private const DELAI_RETRAIT_HEURES = 72;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Create a reservation for an edition.
     */
    public function reserver(
        int $adherentId,
        int $editionId,
        int $siteRetraitId
    ): Reservation {
        return $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use (
                $adherentId,
                $editionId,
                $siteRetraitId
            ): Reservation {

                $adherent = $em->find(Adherent::class, $adherentId);
                $edition = $em->find(Edition::class, $editionId);
                $site = $em->find(Site::class, $siteRetraitId);

                if (!$adherent || !$adherent->isActif()) {
                    throw new \DomainException('Adhérent introuvable ou inactif.');
                }

                if (!$edition || !$site) {
                    throw new \DomainException('Edition ou site introuvable.');
                }

                if (!$this->aUnAbonnementValide($em, $adherent)) {
                    throw new \DomainException('Aucun abonnement valide.');
                }

                // Prevent duplicate active reservations.
                $existing = $em->createQueryBuilder()
                    ->select('r')
                    ->from(Reservation::class, 'r')
                    ->where('r.adherent = :adherent')
                    ->andWhere('r.edition = :edition')
                    ->andWhere('r.statut IN (:statuts)')
                    ->setParameter('adherent', $adherent)
                    ->setParameter('edition', $edition)
                    ->setParameter('statuts', [
                        'EN_ATTENTE',
                        'TRANSFERT_EN_COURS',
                        'PRETE_A_RETIRER',
                    ])
                    ->setMaxResults(1)
                    ->getQuery()
                    ->getOneOrNullResult();

                if ($existing) {
                    throw new \DomainException(
                        'Vous avez déjà une réservation active pour cette édition.'
                    );
                }

                // If a copy is available at the chosen site, it can be borrowed directly.
                $availableHere = $em->getRepository(Exemplaire::class)->count([
                    'edition' => $edition,
                    'site' => $site,
                    'statut' => 'DISPONIBLE',
                ]);

                if ($availableHere > 0) {
                    throw new \DomainException(
                        'Un exemplaire est disponible dans ce site. Vous pouvez directement l’emprunter.'
                    );
                }

                $reservation = (new Reservation())
                    ->setDateReservation(new \DateTimeImmutable())
                    ->setStatut('EN_ATTENTE')
                    ->setAdherent($adherent)
                    ->setEdition($edition)
                    ->setSiteRetrait($site);

                // Count people already waiting for this edition.
                $queueCount = (int) $em->createQueryBuilder()
                    ->select('COUNT(r.id)')
                    ->from(Reservation::class, 'r')
                    ->where('r.edition = :edition')
                    ->andWhere('r.statut IN (:statuts)')
                    ->setParameter('edition', $edition)
                    ->setParameter('statuts', [
                        'EN_ATTENTE',
                        'TRANSFERT_EN_COURS',
                        'PRETE_A_RETIRER',
                    ])
                    ->getQuery()
                    ->getSingleScalarResult();

                // If nobody is waiting and another site has a copy,
                // request its transfer immediately.
                if ($queueCount === 0) {
                    $availableCopy = $em->getRepository(Exemplaire::class)->findOneBy([
                        'edition' => $edition,
                        'statut' => 'DISPONIBLE',
                    ]);

                    if ($availableCopy && $availableCopy->getSite()->getId() !== $site->getId()) {

                        $reservation
                            ->setStatut('TRANSFERT_EN_COURS')
                            ->setExemplaireAttribue($availableCopy);

                        $transfer = (new Transfert())
                            ->setDateDemande(new \DateTimeImmutable())
                            ->setStatut('DEMANDE')
                            ->setExemplaire($availableCopy)
                            ->setSiteSource($availableCopy->getSite())
                            ->setSiteDestination($site)
                            ->setReservationLiee($reservation);

                        $availableCopy->setStatut('RESERVE');

                        $em->persist($transfer);
                    }
                }

                $em->persist($reservation);

                return $reservation;
            }
        );
    }

    /**
     * Expire reservations whose collection deadline has passed.
     * If another member is waiting, assign the copy to them.
     *
     * Returns the number of expired reservations.
     */
    public function expirerReservations(
        ?\DateTimeImmutable $maintenant = null
    ): int {
        $maintenant ??= new \DateTimeImmutable();

        return $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($maintenant): int {

                $reservations = $em->createQueryBuilder()
                    ->select('r')
                    ->from(Reservation::class, 'r')
                    ->where('r.statut = :statut')
                    ->andWhere('r.dateExpirationRetrait <= :maintenant')
                    ->setParameter('statut', 'PRETE_A_RETIRER')
                    ->setParameter('maintenant', $maintenant)
                    ->getQuery()
                    ->getResult();

                $nombreExpirees = 0;

                foreach ($reservations as $reservation) {
                    $reservation->setStatut('EXPIREE');
                    $nombreExpirees++;

                    $exemplaire = $reservation->getExemplaireAttribue();

                    if (!$exemplaire) {
                        continue;
                    }

                    $reservation->setExemplaireAttribue(null);

                    // Find the oldest waiting reservation for the edition.
                    $prochaine = $em->createQueryBuilder()
                        ->select('r')
                        ->from(Reservation::class, 'r')
                        ->where('r.edition = :edition')
                        ->andWhere('r.statut = :statut')
                        ->setParameter('edition', $reservation->getEdition())
                        ->setParameter('statut', 'EN_ATTENTE')
                        ->orderBy('r.dateReservation', 'ASC')
                        ->addOrderBy('r.id', 'ASC')
                        ->setMaxResults(1)
                        ->getQuery()
                        ->getOneOrNullResult();

                    if (!$prochaine) {
                        $exemplaire->setStatut('DISPONIBLE');
                        continue;
                    }

                    $siteActuel = $exemplaire->getSite();
                    $siteRetrait = $prochaine->getSiteRetrait();

                    if ($siteActuel->getId() === $siteRetrait->getId()) {

                        // The copy is already at the requested site.
                        $prochaine
                            ->setExemplaireAttribue($exemplaire)
                            ->setDateMiseDeCote($maintenant)
                            ->setDateExpirationRetrait(
                                $maintenant->modify('+' . self::DELAI_RETRAIT_HEURES . ' hours')
                            )
                            ->setStatut('PRETE_A_RETIRER');

                        $exemplaire->setStatut('RESERVE');

                    } else {

                        // The next member belongs to another site.
                        $prochaine
                            ->setExemplaireAttribue($exemplaire)
                            ->setStatut('TRANSFERT_EN_COURS');

                        $transfert = (new Transfert())
                            ->setDateDemande($maintenant)
                            ->setStatut('DEMANDE')
                            ->setExemplaire($exemplaire)
                            ->setSiteSource($siteActuel)
                            ->setSiteDestination($siteRetrait)
                            ->setReservationLiee($prochaine);

                        $exemplaire->setStatut('RESERVE');

                        $em->persist($transfert);
                    }
                }

                return $nombreExpirees;
            }
        );
    }

    private function aUnAbonnementValide(
        EntityManagerInterface $em,
        Adherent $adherent
    ): bool {
        $abonnement = $em->createQueryBuilder()
            ->select('a')
            ->from(Abonnement::class, 'a')
            ->where('a.adherent = :adherent')
            ->andWhere('a.dateDebut <= :today')
            ->andWhere('a.dateFin >= :today')
            ->setParameter('adherent', $adherent)
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $abonnement !== null;
    }
}
