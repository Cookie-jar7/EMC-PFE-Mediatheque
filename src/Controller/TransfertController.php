<?php

namespace App\Controller;

use App\Entity\Transfert;
use App\Service\TransfertService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/transfert')]
final class TransfertController extends AbstractController
{
    #[Route('/{id}/expedier', name: 'app_transfert_expedier', methods: ['POST'])]
    public function expedier(
        Request $request,
        Transfert $transfert,
        TransfertService $service
    ): Response {
        if (!$this->isCsrfTokenValid(
            'expedier_'.$transfert->getId(),
            $request->getPayload()->getString('_token')
        )) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        try {
            $service->expedier($transfert->getId());
            $this->addFlash('success', 'Transfert expédié.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_reservation_index');
    }

    #[Route('/{id}/recevoir', name: 'app_transfert_recevoir', methods: ['POST'])]
    public function recevoir(
        Request $request,
        Transfert $transfert,
        TransfertService $service
    ): Response {
        if (!$this->isCsrfTokenValid(
            'recevoir_'.$transfert->getId(),
            $request->getPayload()->getString('_token')
        )) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        try {
            $service->recevoir($transfert->getId());
            $this->addFlash('success', 'Transfert réceptionné.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_reservation_index');
    }
}
