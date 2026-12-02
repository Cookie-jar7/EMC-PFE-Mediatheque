<?php

namespace App\Controller;

use App\Entity\Oeuvre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CatalogueController extends AbstractController
{
    #[Route('/catalogue', name: 'app_catalogue_index', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $search = trim($request->query->getString('q'));

        $qb = $em->createQueryBuilder()
            ->select('DISTINCT o')
            ->from(Oeuvre::class, 'o')
            ->leftJoin('o.editions', 'edition')
            ->leftJoin('o.categories', 'category')
            ->leftJoin('o.contributions', 'contribution')
            ->leftJoin('contribution.contributeur', 'contributeur');

        if ($search !== '') {
            $qb->andWhere(
                $qb->expr()->orX(
                    'LOWER(o.titre) LIKE LOWER(:term)',
                    'LOWER(o.synopsis) LIKE LOWER(:term)',
                    'LOWER(edition.isbn) LIKE LOWER(:term)',
                    'LOWER(edition.editeur) LIKE LOWER(:term)',
                    'LOWER(contributeur.nom) LIKE LOWER(:term)',
                    'LOWER(contributeur.prenom) LIKE LOWER(:term)',
                    'LOWER(category.nom) LIKE LOWER(:term)'
                )
            )->setParameter('term', '%'.$search.'%');
        }

        $oeuvres = $qb->orderBy('o.titre', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('catalogue/index.html.twig', [
            'oeuvres' => $oeuvres,
            'search' => $search,
        ]);
    }

    #[Route('/catalogue/{id}', name: 'app_catalogue_show', methods: ['GET'])]
    public function show(Oeuvre $oeuvre): Response
    {
        return $this->render('catalogue/show.html.twig', [
            'oeuvre' => $oeuvre,
        ]);
    }
}
