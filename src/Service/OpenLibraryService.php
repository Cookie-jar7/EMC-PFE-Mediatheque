<?php

namespace App\Service;

use App\Entity\Contributeur;
use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Oeuvre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class OpenLibraryService
{
    private const API_URL = 'https://openlibrary.org/api/books';
    private const MAX_BATCH_SIZE = 100;

    public function __construct(
        private HttpClientInterface $client,
        private EntityManagerInterface $em
    ) {
    }

    public function preview(array $rawIsbns): array
    {
        if (count($rawIsbns) > self::MAX_BATCH_SIZE) {
            throw new \DomainException('Maximum 100 ISBNs per batch.');
        }

        $valid = [];
        $results = [];

        foreach ($rawIsbns as $raw) {
            $raw = (string) $raw;

            if (trim($raw) === '') {
                continue;
            }

            $isbn = $this->normalizeIsbn($raw);

            if (!$isbn) {
                $results[] = [
                    'isbn' => $raw,
                    'status' => 'invalid',
                    'error' => 'Format ISBN invalide.',
                ];
                continue;
            }

            $valid[$isbn] = $isbn;
        }

        foreach (array_chunk(array_values($valid), 20) as $batch) {
            $bibkeys = implode(',', array_map(
                fn (string $isbn) => 'ISBN:'.$isbn,
                $batch
            ));

            try {
                $response = $this->client->request('GET', self::API_URL, [
                    'query' => [
                        'bibkeys' => $bibkeys,
                        'format' => 'json',
                        'jscmd' => 'data',
                    ],
                    'headers' => [
                        'User-Agent' => 'MediathequePFE/1.0',
                    ],
                    'timeout' => 15,
                ]);

                $data = $response->toArray(false);

                if ($response->getStatusCode() >= 400) {
                    throw new \RuntimeException('Open Library returned an error.');
                }
            } catch (\Throwable $e) {
                foreach ($batch as $isbn) {
                    $results[] = [
                        'isbn' => $isbn,
                        'status' => 'error',
                        'error' => 'Open Library est momentanément indisponible.',
                    ];
                }
                continue;
            }

            foreach ($batch as $isbn) {
                $book = $data['ISBN:'.$isbn] ?? null;

                if (!is_array($book) || empty($book['title'])) {
                    $results[] = [
                        'isbn' => $isbn,
                        'status' => 'not_found',
                        'error' => 'Aucun livre trouvé pour cet ISBN.',
                    ];
                    continue;
                }

                $existing = $this->em->getRepository(Edition::class)
                    ->findOneBy(['isbn' => $isbn]);

                $authors = array_values(array_filter(array_map(
                    fn (array $author) => trim($author['name'] ?? ''),
                    $book['authors'] ?? []
                )));

                $publishers = array_values(array_filter(array_map(
                    fn (array $publisher) => trim($publisher['name'] ?? ''),
                    $book['publishers'] ?? []
                )));

                $publishDate = $book['publish_date'] ?? null;
                $year = null;

                if ($publishDate && preg_match('/\b(\d{4})\b/', $publishDate, $match)) {
                    $year = (int) $match[1];
                }

                $cover = $book['cover']['medium']
                    ?? $book['cover']['large']
                    ?? $book['cover']['small']
                    ?? null;

                $results[] = [
                    'isbn' => $isbn,
                    'status' => $existing ? 'duplicate' : 'ready',
                    'title' => $book['title'],
                    'authors' => $authors,
                    'publisher' => implode(', ', $publishers),
                    'publish_date' => $publishDate,
                    'year' => $year,
                    'pages' => $book['number_of_pages'] ?? null,
                    'cover_url' => $cover,
                    'source_url' => $book['url'] ?? null,
                ];
            }
        }

        return $results;
    }

    public function import(array $isbns): array
    {
        $previews = $this->preview($isbns);
        $imported = [];
        $skipped = [];

        foreach ($previews as $book) {
            if ($book['status'] !== 'ready') {
                $skipped[] = $book;
                continue;
            }

            $isbn = $book['isbn'];

            // Check again to avoid importing an ISBN that was added after preview.
            if ($this->em->getRepository(Edition::class)->findOneBy(['isbn' => $isbn])) {
                $book['status'] = 'duplicate';
                $skipped[] = $book;
                continue;
            }

            $oeuvre = (new Oeuvre())
                ->setTitre(mb_substr($book['title'], 0, 255))
                ->setType('LIVRE');

            $edition = (new Edition())
                ->setOeuvre($oeuvre)
                ->setIsbn($isbn)
                ->setEditeur(
                    $book['publisher'] !== ''
                        ? mb_substr($book['publisher'], 0, 150)
                        : null
                )
                ->setAnneePublication($book['year'])
                ->setNombrePages($book['pages'] ? (int) $book['pages'] : null)
                ->setCouvertureUrl(
                    $book['cover_url']
                        ? mb_substr($book['cover_url'], 0, 500)
                        : null
                );

            $oeuvre->addEdition($edition);

            $this->em->persist($oeuvre);
            $this->em->persist($edition);

            foreach ($book['authors'] as $authorName) {
                $parts = preg_split('/\s+/', trim($authorName));
                $nom = array_pop($parts);
                $prenom = $parts ? implode(' ', $parts) : null;

                $contributeur = $this->em->getRepository(Contributeur::class)
                    ->findOneBy([
                        'nom' => $nom,
                        'prenom' => $prenom,
                    ]);

                if (!$contributeur) {
                    $contributeur = (new Contributeur())
                        ->setNom($nom)
                        ->setPrenom($prenom);

                    $this->em->persist($contributeur);
                }

                $contribution = (new Contribution())
                    ->setRole('AUTEUR')
                    ->setOeuvre($oeuvre)
                    ->setEdition($edition)
                    ->setContributeur($contributeur);

                $oeuvre->addContribution($contribution);
                $edition->addContribution($contribution);
                $contributeur->addContribution($contribution);

                $this->em->persist($contribution);
            }

            $this->em->flush();
            $imported[] = $isbn;
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
        ];
    }

    private function normalizeIsbn(string $raw): ?string
    {
        $isbn = strtoupper(preg_replace('/[\s-]+/', '', trim($raw)));

        if (!preg_match('/^(?:\d{9}[\dX]|\d{13})$/', $isbn)) {
            return null;
        }

        return $isbn;
    }
}
