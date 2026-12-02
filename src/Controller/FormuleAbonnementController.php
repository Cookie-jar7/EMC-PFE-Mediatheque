<?php

namespace App\Controller;

use App\Entity\FormuleAbonnement;
use App\Form\FormuleAbonnementType;
use App\Repository\FormuleAbonnementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/formule/abonnement')]
final class FormuleAbonnementController extends AbstractController
{
    #[Route(name: 'app_formule_abonnement_index', methods: ['GET'])]
    public function index(FormuleAbonnementRepository $formuleAbonnementRepository): Response
    {
        return $this->render('formule_abonnement/index.html.twig', [
            'formule_abonnements' => $formuleAbonnementRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_formule_abonnement_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $formuleAbonnement = new FormuleAbonnement();
        $form = $this->createForm(FormuleAbonnementType::class, $formuleAbonnement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($formuleAbonnement);
            $entityManager->flush();

            return $this->redirectToRoute('app_formule_abonnement_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('formule_abonnement/new.html.twig', [
            'formule_abonnement' => $formuleAbonnement,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_formule_abonnement_show', methods: ['GET'])]
    public function show(FormuleAbonnement $formuleAbonnement): Response
    {
        return $this->render('formule_abonnement/show.html.twig', [
            'formule_abonnement' => $formuleAbonnement,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_formule_abonnement_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, FormuleAbonnement $formuleAbonnement, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(FormuleAbonnementType::class, $formuleAbonnement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_formule_abonnement_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('formule_abonnement/edit.html.twig', [
            'formule_abonnement' => $formuleAbonnement,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_formule_abonnement_delete', methods: ['POST'])]
    public function delete(Request $request, FormuleAbonnement $formuleAbonnement, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$formuleAbonnement->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($formuleAbonnement);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_formule_abonnement_index', [], Response::HTTP_SEE_OTHER);
    }
}
