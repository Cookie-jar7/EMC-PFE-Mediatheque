<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Transfert;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/reservation')]
final class ReservationController extends AbstractController
{
    #[Route(name: 'app_reservation_index', methods: ['GET'])]
    public function index(
        ReservationRepository $repository,
        EntityManagerInterface $em
    ): Response {
        return $this->render('reservation/index.html.twig', [
            'reservations' => $repository->findAll(),
            'transferts' => $em->getRepository(Transfert::class)->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, ReservationService $service): Response
    {
        $reservation = new Reservation();
        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $adherent = $reservation->getAdherent();
            $edition = $reservation->getEdition();
            $site = $reservation->getSiteRetrait();

            if (!$adherent || !$edition || !$site) {
                $this->addFlash('error', 'Select a member, edition and pickup branch.');
            } else {
                try {
                    $service->reserver($adherent->getId(), $edition->getId(), $site->getId());
                    $this->addFlash('success', 'Reservation created.');
                    return $this->redirectToRoute('app_reservation_index');
                } catch (\DomainException $e) {
                    $this->addFlash('error', $e->getMessage());
                }
            }
        }

        return $this->render('reservation/new.html.twig', [
            'reservation' => $reservation,
            'form' => $form,
        ]);
    }

    #[Route('/maintenance/expirer', name: 'app_reservation_expirer', methods: ['POST'])]
    public function expirer(Request $request, ReservationService $service): Response
    {
        if (!$this->isCsrfTokenValid('expirer_reservations', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        try {
            $service->expirerReservations();
            $this->addFlash('success', 'Expired reservations processed.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('app_reservation_index');
    }

    #[Route('/{id}', name: 'app_reservation_show', methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        return $this->render('reservation/show.html.twig', ['reservation' => $reservation]);
    }

    #[Route('/{id}/edit', name: 'app_reservation_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Reservation $reservation, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            return $this->redirectToRoute('app_reservation_index', [], Response::HTTP_SEE_OTHER);
        }
        return $this->render('reservation/edit.html.twig', ['reservation' => $reservation, 'form' => $form]);
    }

    #[Route('/{id}', name: 'app_reservation_delete', methods: ['POST'])]
    public function delete(Request $request, Reservation $reservation, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $em->remove($reservation);
            $em->flush();
        }
        return $this->redirectToRoute('app_reservation_index', [], Response::HTTP_SEE_OTHER);
    }
}
