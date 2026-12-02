<?php

namespace App\Controller;

use App\Entity\Abonnement;
use App\Entity\Emprunt;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class EspaceAdherentController extends AbstractController
{
    #[Route('/espace-adherent', name: 'app_espace_adherent', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User || !$user->getAdherent()) {
            throw $this->createAccessDeniedException();
        }

        $adherent = $user->getAdherent();

        $emprunts = $em->getRepository(Emprunt::class)->findBy(
            ['adherent' => $adherent],
            ['dateEmprunt' => 'DESC']
        );

        $reservations = $em->getRepository(Reservation::class)->findBy(
            ['adherent' => $adherent],
            ['dateReservation' => 'DESC']
        );

        $abonnements = $em->getRepository(Abonnement::class)->findBy(
            ['adherent' => $adherent],
            ['dateFin' => 'DESC']
        );

        return $this->render('espace_adherent/index.html.twig', [
            'adherent' => $adherent,
            'emprunts' => $emprunts,
            'reservations' => $reservations,
            'abonnements' => $abonnements,
        ]);
    }
}
