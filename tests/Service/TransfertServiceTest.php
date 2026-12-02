<?php

namespace App\Tests\Service;

use App\Entity\Transfert;
use App\Service\TransfertService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class TransfertServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private TransfertService $service;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();

        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();

        $this->service = new TransfertService($this->em);
    }

    protected function tearDown(): void
    {
        if (isset($this->em) && $this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }

        parent::tearDown();
    }

    public function testDispatchAndReceiveTransfer(): void
    {
        $transferts = $this->em->getRepository(Transfert::class)
            ->findBy(['statut' => 'DEMANDE']);

        $transfert = null;

        foreach ($transferts as $candidate) {
            $reservation = $candidate->getReservationLiee();

            if ($reservation && $reservation->getStatut() === 'TRANSFERT_EN_COURS') {
                $transfert = $candidate;
                break;
            }
        }

        if (!$transfert) {
            self::markTestSkipped(
                'No pending transfer linked to an active reservation in fixtures.'
            );
        }

        $id = $transfert->getId();

        // Dispatch from the source branch.
        $this->service->expedier($id);

        self::assertSame('EN_TRANSIT', $transfert->getStatut());
        self::assertSame('EN_TRANSIT', $transfert->getExemplaire()->getStatut());

        // Receive at the destination branch.
        $this->service->recevoir($id);

        self::assertSame('RECU', $transfert->getStatut());
        self::assertSame(
            'PRETE_A_RETIRER',
            $transfert->getReservationLiee()->getStatut()
        );
        self::assertSame('RESERVE', $transfert->getExemplaire()->getStatut());
        self::assertSame(
            $transfert->getSiteDestination()->getId(),
            $transfert->getExemplaire()->getSite()->getId()
        );
        self::assertNotNull($transfert->getReservationLiee()->getDateExpirationRetrait());
    }
}
