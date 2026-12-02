<?php

namespace App\Tests\Service;

use App\Entity\Emprunt;
use App\Entity\Penalite;
use App\Service\IncidentEmpruntService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class IncidentEmpruntServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private IncidentEmpruntService $service;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();

        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();

        $this->service = new IncidentEmpruntService($this->em);
    }

    protected function tearDown(): void
    {
        if (isset($this->em) && $this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }

        parent::tearDown();
    }

    public function testDamagedCopyCreatesPenalty(): void
    {
        $emprunt = $this->em->getRepository(Emprunt::class)
            ->findOneBy(['statut' => 'EN_COURS']);

        self::assertNotNull($emprunt);

        $this->service->signalerDommage($emprunt->getId());

        self::assertSame('ABIME', $emprunt->getStatut());
        self::assertSame('ABIME', $emprunt->getExemplaire()->getStatut());
        self::assertSame('ABIME', $emprunt->getExemplaire()->getEtatPhysique());

        $penalite = $this->em->getRepository(Penalite::class)
            ->findOneBy(['emprunt' => $emprunt]);

        self::assertNotNull($penalite);
        self::assertSame('50.00', $penalite->getMontant());
    }

    public function testLostCopyCreatesPenalty(): void
    {
        $emprunt = $this->em->getRepository(Emprunt::class)
            ->findOneBy(['statut' => 'EN_COURS']);

        self::assertNotNull($emprunt);

        $this->service->signalerPerte($emprunt->getId());

        self::assertSame('PERDU', $emprunt->getStatut());
        self::assertSame('PERDU', $emprunt->getExemplaire()->getStatut());

        $penalite = $this->em->getRepository(Penalite::class)
            ->findOneBy(['emprunt' => $emprunt]);

        self::assertNotNull($penalite);
        self::assertSame('300.00', $penalite->getMontant());
    }
}
