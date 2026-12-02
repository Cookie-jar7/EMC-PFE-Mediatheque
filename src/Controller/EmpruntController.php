<?php

namespace App\Controller;

use App\Entity\Emprunt;
use App\Entity\Reservation;
use App\Form\EmpruntType;
use App\Repository\EmpruntRepository;
use App\Service\EmpruntService;
use App\Service\IncidentEmpruntService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/emprunt')]
final class EmpruntController extends AbstractController
{
    #[Route(name: 'app_emprunt_index', methods: ['GET'])]
    public function index(EmpruntRepository $empruntRepository): Response
    {
        return $this->render('emprunt/index.html.twig', [
            'emprunts' => $empruntRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_emprunt_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EmpruntService $service): Response
    {
        $emprunt = new Emprunt();
        $form = $this->createForm(EmpruntType::class, $emprunt);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $adherent = $emprunt->getAdherent();
            $exemplaire = $emprunt->getExemplaire();

            if (!$adherent || !$exemplaire) {
                $this->addFlash('error', 'Veuillez sélectionner un adhérent et un exemplaire.');
            } else {
                try {
                    $service->emprunter($adherent->getId(), $exemplaire->getId());
                    $this->addFlash('success', 'Emprunt enregistré.');
                    return $this->redirectToRoute('app_emprunt_index');
                } catch (\DomainException $e) {
                    $this->addFlash('error', $e->getMessage());
                }
            }
        }

        return $this->render('emprunt/new.html.twig', [
            'emprunt' => $emprunt,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/retourner', name: 'app_emprunt_retourner', methods: ['POST'])]
    public function retourner(
        Request $request,
        Emprunt $emprunt,
        EmpruntService $service
    ): Response {
        $this->checkCsrf($request, 'retourner_'.$emprunt->getId());

        try {
            $service->retourner($emprunt->getId());
            $this->addFlash('success', 'Exemplaire retourné.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_emprunt_index');
    }

    #[Route('/{id}/prolonger', name: 'app_emprunt_prolonger', methods: ['POST'])]
    public function prolonger(
        Request $request,
        Emprunt $emprunt,
        EmpruntService $service
    ): Response {
        $this->checkCsrf($request, 'prolonger_'.$emprunt->getId());

        try {
            $service->prolonger($emprunt->getId());
            $this->addFlash('success', 'Emprunt prolongé.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_emprunt_index');
    }

    #[Route('/reservation/{id}/retirer', name: 'app_emprunt_retirer_reservation', methods: ['POST'])]
    public function retirerReservation(
        Request $request,
        Reservation $reservation,
        EmpruntService $service
    ): Response {
        $this->checkCsrf($request, 'retirer_'.$reservation->getId());

        try {
            $service->retirerReservation($reservation->getId());
            $this->addFlash('success', 'Réservation retirée et emprunt créé.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_reservation_index');
    }

    #[Route('/{id}/signaler-dommage', name: 'app_emprunt_signaler_dommage', methods: ['POST'])]
    public function signalerDommage(
        Request $request,
        Emprunt $emprunt,
        IncidentEmpruntService $service
    ): Response {
        $this->checkCsrf($request, 'dommage_'.$emprunt->getId());

        try {
            $service->signalerDommage($emprunt->getId());
            $this->addFlash('success', 'Dommage enregistré.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_emprunt_index');
    }

    #[Route('/{id}/signaler-perte', name: 'app_emprunt_signaler_perte', methods: ['POST'])]
    public function signalerPerte(
        Request $request,
        Emprunt $emprunt,
        IncidentEmpruntService $service
    ): Response {
        $this->checkCsrf($request, 'perte_'.$emprunt->getId());

        try {
            $service->signalerPerte($emprunt->getId());
            $this->addFlash('success', 'Perte enregistrée.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_emprunt_index');
    }

    #[Route('/{id}', name: 'app_emprunt_show', methods: ['GET'])]
    public function show(Emprunt $emprunt): Response
    {
        return $this->render('emprunt/show.html.twig', [
            'emprunt' => $emprunt,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_emprunt_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Emprunt $emprunt,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(EmpruntType::class, $emprunt);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_emprunt_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('emprunt/edit.html.twig', [
            'emprunt' => $emprunt,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_emprunt_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Emprunt $emprunt,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid(
            'delete'.$emprunt->getId(),
            $request->getPayload()->getString('_token')
        )) {
            $entityManager->remove($emprunt);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_emprunt_index', [], Response::HTTP_SEE_OTHER);
    }

    private function checkCsrf(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid(
            $tokenId,
            $request->getPayload()->getString('_token')
        )) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
