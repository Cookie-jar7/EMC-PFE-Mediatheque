<?php

namespace App\Controller;

use App\Service\OpenLibraryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BIBLIOTHECAIRE')]
#[Route('/open-library')]
class OpenLibraryController extends AbstractController
{
    #[Route('', name: 'app_open_library_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('open_library/index.html.twig', [
            'results' => [],
            'input' => '',
        ]);
    }

    #[Route('/preview', name: 'app_open_library_preview', methods: ['POST'])]
    public function preview(
        Request $request,
        OpenLibraryService $service
    ): Response {
        if (!$this->isCsrfTokenValid(
            'open_library_preview',
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $input = $request->request->getString('isbns');
        $isbns = preg_split('/[\s,;]+/', trim($input), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        try {
            $results = $service->preview($isbns);
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
            $results = [];
        }

        return $this->render('open_library/index.html.twig', [
            'results' => $results,
            'input' => $input,
        ]);
    }

    #[Route('/import', name: 'app_open_library_import', methods: ['POST'])]
    public function import(
        Request $request,
        OpenLibraryService $service
    ): Response {
        if (!$this->isCsrfTokenValid(
            'open_library_import',
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $isbns = $request->request->all('isbns');

        try {
            $result = $service->import($isbns);

            $this->addFlash(
                'success',
                count($result['imported']).' livre(s) importé(s).'
            );

            if ($result['skipped']) {
                $this->addFlash(
                    'error',
                    count($result['skipped']).' ISBN(s) ignoré(s) : doublons, erreurs ou livres introuvables.'
                );
            }
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_open_library_index');
    }
}
