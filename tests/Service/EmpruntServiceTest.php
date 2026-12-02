<?php

namespace App\Tests\Service;

use App\Entity\Reservation;
use App\Entity\Abonnement;
use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Exemplaire;
use App\Entity\Penalite;
use App\Service\EmpruntService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class EmpruntServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private EmpruntService $service;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();

        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->service = new EmpruntService($this->em);
        $this->em->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->em) && $this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }

        parent::tearDown();
    }

    public function testBorrowingAndReturningLateCreatesPenalty(): void
    {
        $adherent = $this->findEligibleAdherent();
        $exemplaire = $this->em->getRepository(Exemplaire::class)
            ->findOneBy(['statut' => 'DISPONIBLE']);

        self::assertNotNull($adherent, 'No eligible member found in fixtures.');
        self::assertNotNull($exemplaire, 'No available copy found in fixtures.');

        $service = $this->service;
        // Borrow the copy.
        $emprunt = $service->emprunter(
            $adherent->getId(),
            $exemplaire->getId()
        );

        $empruntId = $emprunt->getId();

        $this->em->clear();

        $emprunt = $this->em->find(Emprunt::class, $empruntId);

        self::assertSame('EN_COURS', $emprunt->getStatut());
        self::assertSame('EMPRUNTE', $emprunt->getExemplaire()->getStatut());

        // Return two days after the due date.
        $dateRetour = $emprunt->getDateRetourPrevue()->modify('+2 days');

        $service->retourner($empruntId, $dateRetour);

        $this->em->clear();

        $emprunt = $this->em->find(Emprunt::class, $empruntId);
        $penalites = $this->em->getRepository(Penalite::class)
            ->findBy(['emprunt' => $emprunt]);

        self::assertSame('RETOURNE', $emprunt->getStatut());
        self::assertCount(1, $penalites);
        self::assertSame('RETARD', $penalites[0]->getMotif());
        self::assertSame('1.00', $penalites[0]->getMontant());
    }


public function testCannotBorrowUnavailableCopy(): void
{
    $adherent = $this->findEligibleAdherent();
    $exemplaire = $this->em->getRepository(Exemplaire::class)
        ->findOneBy(['statut' => 'EMPRUNTE']);

    self::assertNotNull($adherent);
    self::assertNotNull($exemplaire);

    $this->expectException(\DomainException::class);

    $this->service->emprunter($adherent->getId(), $exemplaire->getId());
}

public function testReturningCopyServesOldestWaitingReservation(): void
{
    $reservations = $this->em->getRepository(Reservation::class)
        ->findBy(
            ['statut' => 'EN_ATTENTE'],
            ['dateReservation' => 'ASC', 'id' => 'ASC']
        );

    $loans = $this->em->getRepository(Emprunt::class)
        ->findBy(['statut' => 'EN_COURS']);

    foreach ($reservations as $reservation) {
        foreach ($loans as $loan) {
            $copy = $loan->getExemplaire();

            if (
                $reservation->getEdition()->getId() !== $copy->getEdition()->getId()
                || !$copy->getSite()
            ) {
                continue;
            }

            // For this test, make the pickup branch the copy's current branch.
            $reservation->setSiteRetrait($copy->getSite());
            $this->em->flush();

            $this->service->retourner($loan->getId());

            $this->em->refresh($reservation);

            self::assertSame('PRETE_A_RETIRER', $reservation->getStatut());
            self::assertSame('RESERVE', $copy->getStatut());

            return;
        }
    }

    self::markTestSkipped('No matching active loan and waiting reservation in fixtures.');
}

public function testCollectingReadyReservationCreatesLoan(): void
{
    $reservation = $this->prepareReadyReservation(
        (new \DateTimeImmutable())->modify('+72 hours')
    );

    if (!$reservation) {
        self::markTestSkipped('No eligible reservation and available copy in fixtures.');
    }

    $loan = $this->service->retirerReservation($reservation->getId());

    self::assertSame('EN_COURS', $loan->getStatut());
    self::assertSame('RETIREE', $reservation->getStatut());
    self::assertSame('EMPRUNTE', $reservation->getExemplaireAttribue()->getStatut());
}

public function testExpiredReservationCannotBeCollected(): void
{
    $reservation = $this->prepareReadyReservation(
        (new \DateTimeImmutable())->modify('-1 hour')
    );

    if (!$reservation) {
        self::markTestSkipped('No eligible reservation and available copy in fixtures.');
    }

    $this->expectException(\DomainException::class);

    $this->service->retirerReservation($reservation->getId());
}

/**
 * Prepare an existing fixture reservation for a collection test.
 */
private function prepareReadyReservation(
    \DateTimeImmutable $expiration
): ?Reservation {
    $reservations = $this->em->getRepository(Reservation::class)
        ->findBy(['statut' => 'EN_ATTENTE']);

    foreach ($reservations as $reservation) {
        $adherent = $reservation->getAdherent();

        if (!$adherent || !$adherent->isActif()) {
            continue;
        }

        $abonnement = $this->em->createQueryBuilder()
            ->select('a', 'f')
            ->from(Abonnement::class, 'a')
            ->join('a.formule', 'f')
            ->where('a.adherent = :adherent')
            ->andWhere('a.dateDebut <= :today')
            ->andWhere('a.dateFin >= :today')
            ->setParameter('adherent', $adherent)
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$abonnement) {
            continue;
        }

        $formule = $abonnement->getFormule();

        $nombreEmprunts = $this->em->getRepository(Emprunt::class)->count([
            'adherent' => $adherent,
            'statut' => 'EN_COURS',
        ]);

        if ($nombreEmprunts >= $formule->getMaxEmpruntsSimultanes()) {
            continue;
        }

        $copy = $this->em->getRepository(Exemplaire::class)->findOneBy([
            'edition' => $reservation->getEdition(),
            'statut' => 'DISPONIBLE',
        ]);

        if (!$copy || !$copy->getSite()) {
            continue;
        }

        $now = new \DateTimeImmutable();

        $reservation
            ->setSiteRetrait($copy->getSite())
            ->setExemplaireAttribue($copy)
            ->setDateMiseDeCote($now)
            ->setDateExpirationRetrait($expiration)
            ->setStatut('PRETE_A_RETIRER');

        $copy->setStatut('RESERVE');

        $this->em->flush();

        return $reservation;
    }

    return null;
}


    private function findEligibleAdherent(): ?Adherent
    {
        $adherents = $this->em->getRepository(Adherent::class)
            ->findBy(['actif' => true]);

        foreach ($adherents as $adherent) {
            $abonnement = $this->em->createQueryBuilder()
                ->select('a', 'f')
                ->from(Abonnement::class, 'a')
                ->join('a.formule', 'f')
                ->where('a.adherent = :adherent')
                ->andWhere('a.dateDebut <= :today')
                ->andWhere('a.dateFin >= :today')
                ->setParameter('adherent', $adherent)
                ->setParameter('today', new \DateTimeImmutable('today'))
                ->orderBy('a.dateFin', 'DESC')
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();

            if (!$abonnement) {
                continue;
            }

            $nombreEmprunts = $this->em->getRepository(Emprunt::class)->count([
                'adherent' => $adherent,
                'statut' => 'EN_COURS',
            ]);

            if ($nombreEmprunts < $abonnement->getFormule()->getMaxEmpruntsSimultanes()) {
                return $adherent;
            }
        }

        return null;
    }
}
