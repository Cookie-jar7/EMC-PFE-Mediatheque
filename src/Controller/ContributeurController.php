<?php

namespace App\Controller;

use App\Entity\Contributeur;
use App\Form\ContributeurType;
use App\Repository\ContributeurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/contributeur')]
final class ContributeurController extends AbstractController
{
    #[Route(name: 'app_contributeur_index', methods: ['GET'])]
    public function index(ContributeurRepository $contributeurRepository): Response
    {
        return $this->render('contributeur/index.html.twig', [
            'contributeurs' => $contributeurRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_contributeur_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $contributeur = new Contributeur();
        $form = $this->createForm(ContributeurType::class, $contributeur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($contributeur);
            $entityManager->flush();

            return $this->redirectToRoute('app_contributeur_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('contributeur/new.html.twig', [
            'contributeur' => $contributeur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_contributeur_show', methods: ['GET'])]
    public function show(Contributeur $contributeur): Response
    {
        return $this->render('contributeur/show.html.twig', [
            'contributeur' => $contributeur,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_contributeur_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Contributeur $contributeur, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ContributeurType::class, $contributeur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_contributeur_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('contributeur/edit.html.twig', [
            'contributeur' => $contributeur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_contributeur_delete', methods: ['POST'])]
    public function delete(Request $request, Contributeur $contributeur, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$contributeur->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($contributeur);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_contributeur_index', [], Response::HTTP_SEE_OTHER);
    }
}
