<?php

namespace App\DataFixtures;

use App\Entity\Abonnement;
use App\Entity\Adherent;
use App\Entity\Categorie;
use App\Entity\Contributeur;
use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Emprunt;
use App\Entity\Exemplaire;
use App\Entity\FormuleAbonnement;
use App\Entity\Oeuvre;
use App\Entity\Penalite;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private const DEMO_PASSWORD = 'Mediatheque2026!';

    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $today = new \DateTimeImmutable('today');

        // -------------------------------------------------
        // 1. Sites
        // -------------------------------------------------

        $siteNord = (new Site())
            ->setCode('SITE_NORD')
            ->setNom('Médiathèque Nord')
            ->setAdresse('Quartier Nord, Agadir')
            ->setTelephone('0528000001');

        $siteSud = (new Site())
            ->setCode('SITE_SUD')
            ->setNom('Médiathèque Sud')
            ->setAdresse('Quartier Sud, Agadir')
            ->setTelephone('0528000002');

        $sites = [$siteNord, $siteSud];

        foreach ($sites as $site) {
            $manager->persist($site);
        }

        // -------------------------------------------------
        // 2. Subscription plans
        // -------------------------------------------------

        $formules = [];

        $formulesData = [
            ['Standard', 3, 21],
            ['Étudiant', 5, 30],
            ['Jeunesse', 2, 14],
        ];

        foreach ($formulesData as [$nom, $max, $duree]) {
            $formule = (new FormuleAbonnement())
                ->setNom($nom)
                ->setMaxEmpruntsSimultanes($max)
                ->setDureeEmpruntJours($duree);

            $manager->persist($formule);
            $formules[] = $formule;
        }

        // -------------------------------------------------
        // 3. Categories
        // -------------------------------------------------

        $categoriesData = [
            ['Littérature', 'litterature'],
            ['Science-fiction', 'science-fiction'],
            ['Fantasy', 'fantasy'],
            ['Policier', 'policier'],
            ['Bande dessinée', 'bande-dessinee'],
            ['Histoire', 'histoire'],
            ['Jeunesse', 'jeunesse'],
            ['Cinéma', 'cinema'],
        ];

        $categories = [];

        foreach ($categoriesData as [$nom, $slug]) {
            $categorie = (new Categorie())
                ->setNom($nom)
                ->setSlug($slug);

            $manager->persist($categorie);
            $categories[$nom] = $categorie;
        }

        // -------------------------------------------------
        // 4. Works and contributors
        // -------------------------------------------------

        $worksData = [
            ['Le Petit Prince', 'LIVRE', 'fr', 'Antoine de Saint-Exupéry'],
            ['Les Misérables', 'LIVRE', 'fr', 'Victor Hugo'],
            ['L’Étranger', 'LIVRE', 'fr', 'Albert Camus'],
            ['Germinal', 'LIVRE', 'fr', 'Émile Zola'],
            ['Madame Bovary', 'LIVRE', 'fr', 'Gustave Flaubert'],
            ['Le Comte de Monte-Cristo', 'LIVRE', 'fr', 'Alexandre Dumas'],
            ['Vingt mille lieues sous les mers', 'LIVRE', 'fr', 'Jules Verne'],
            ['Candide', 'LIVRE', 'fr', 'Voltaire'],
            ['Le Rouge et le Noir', 'LIVRE', 'fr', 'Stendhal'],
            ['Orgueil et Préjugés', 'LIVRE', 'en', 'Jane Austen'],
            ['Jane Eyre', 'LIVRE', 'en', 'Charlotte Brontë'],
            ['1984', 'LIVRE', 'en', 'George Orwell'],
            ['Fahrenheit 451', 'LIVRE', 'en', 'Ray Bradbury'],
            ['Dune', 'LIVRE', 'en', 'Frank Herbert'],
            ['Le Hobbit', 'LIVRE', 'en', 'J. R. R. Tolkien'],
            ['La Peste', 'LIVRE', 'fr', 'Albert Camus'],
            ['Le Nom de la rose', 'LIVRE', 'it', 'Umberto Eco'],
            ['L’Odyssée', 'LIVRE', 'gr', 'Homère'],
            ['Le Tour du monde en 80 jours', 'LIVRE', 'fr', 'Jules Verne'],
            ['Les Fleurs du mal', 'LIVRE', 'fr', 'Charles Baudelaire'],

            ['Astérix le Gaulois', 'BD', 'fr', 'René Goscinny'],
            ['Tintin au Tibet', 'BD', 'fr', 'Hergé'],
            ['Le Lotus bleu', 'BD', 'fr', 'Hergé'],
            ['Persepolis', 'BD', 'fr', 'Marjane Satrapi'],
            ['L’Arabe du futur', 'BD', 'fr', 'Riad Sattouf'],

            ['Le Voyage de Chihiro', 'DVD', 'ja', 'Hayao Miyazaki'],
            ['Les Temps modernes', 'DVD', 'en', 'Charlie Chaplin'],
            ['Le Roi Lion', 'DVD', 'en', 'Roger Allers'],
            ['Princesse Mononoké', 'DVD', 'ja', 'Hayao Miyazaki'],
            ['Intouchables', 'DVD', 'fr', 'Olivier Nakache'],
        ];

        $bookCategories = [
            'Littérature',
            'Science-fiction',
            'Fantasy',
            'Policier',
            'Histoire',
        ];

        $publishers = [
            'Gallimard',
            'Le Livre de Poche',
            'Flammarion',
            'Albin Michel',
            'Casterman',
            'Dargaud',
            'Hachette',
        ];

        $translators = [
            'Marie Dupont',
            'Jean Martin',
            'Sophie Laurent',
            'Pierre Bernard',
            'Claire Moreau',
        ];

        $editions = [];
        $copiesByEdition = [];
        $barcodeNumber = 1;

        foreach ($worksData as $i => [$titre, $type, $langue, $createur]) {

            $oeuvre = (new Oeuvre())
                ->setTitre($titre)
                ->setType($type)
                ->setLangueOriginale($langue)
                ->setAnneeCreation(1900 + (($i * 3) % 120));

            // Assign a main category.
            $categoryName = match ($type) {
                'BD' => 'Bande dessinée',
                'DVD' => 'Cinéma',
                default => $bookCategories[$i % count($bookCategories)],
            };

            $oeuvre->addCategory($categories[$categoryName]);

            if ($i % 3 === 0) {
                $oeuvre->addCategory($categories['Jeunesse']);
            }

            $manager->persist($oeuvre);

            // Add the main contributor.
            $role = match ($type) {
                'BD' => 'SCENARISTE',
                'DVD' => 'REALISATEUR',
                default => 'AUTEUR',
            };

            $contributeur = (new Contributeur())
                ->setNom($createur);

            $contribution = (new Contribution())
                ->setRole($role);

            $oeuvre->addContribution($contribution);
            $contributeur->addContribution($contribution);

            $manager->persist($contributeur);
            $manager->persist($contribution);

            // Two editions per work.
            for ($editionIndex = 0; $editionIndex < 2; $editionIndex++) {

                $editionLanguage = $editionIndex === 0
                    ? $langue
                    : ($langue === 'fr' ? 'en' : 'fr');

                $edition = (new Edition())
                    ->setEditeur($publishers[($i + $editionIndex) % count($publishers)])
                    ->setAnneePublication(1995 + (($i + $editionIndex * 3) % 30))
                    ->setLangue($editionLanguage);

                if ($type === 'DVD') {
                    $edition->setDureeMinutes(85 + (($i * 7) % 45));
                } else {
                    $edition->setNombrePages(120 + (($i * 13) % 380));
                }

                // ISBN is left empty rather than assigning fake ISBNs.
                $oeuvre->addEdition($edition);
                $manager->persist($edition);

                // Add a translator to the second edition of books and comics.
                if ($editionIndex === 1 && $type !== 'DVD') {
                    $translator = (new Contributeur())
                        ->setNom($translators[$i % count($translators)]);

                    $translation = (new Contribution())
                        ->setRole('TRADUCTEUR')
                        ->setEdition($edition);

                    $oeuvre->addContribution($translation);
                    $edition->addContribution($translation);
                    $translator->addContribution($translation);

                    $manager->persist($translator);
                    $manager->persist($translation);
                }

                // -------------------------------------------------
                // 5. Physical copies: five per edition
                // -------------------------------------------------

                $copies = [];

                for ($copyIndex = 0; $copyIndex < 5; $copyIndex++) {

                    $site = ($barcodeNumber % 2 === 0)
                        ? $siteNord
                        : $siteSud;

                    $condition = ['NEUF', 'BON', 'USE'][$barcodeNumber % 3];

                    $acquisitionDate = $today->modify(
                        '-' . (30 + (($barcodeNumber * 17) % 700)) . ' days'
                    );

                    $copy = (new Exemplaire())
                        ->setCodeBarres(sprintf('MED-%06d', $barcodeNumber))
                        ->setStatut('DISPONIBLE')
                        ->setEtatPhysique($condition)
                        ->setDateAcquisition($acquisitionDate)
                        ->setEdition($edition)
                        ->setSite($site);

                    $manager->persist($copy);

                    $copies[] = $copy;
                    $barcodeNumber++;
                }

                $editions[] = $edition;
                $copiesByEdition[] = $copies;
            }
        }

        // -------------------------------------------------
        // 6. Demo accounts and members
        // -------------------------------------------------

        // Administrator and librarian accounts.
        $admin = $this->createUser(
            $manager,
            'admin@mediatheque.local',
            ['ROLE_ADMIN']
        );

        $librarian = $this->createUser(
            $manager,
            'bibliothecaire@mediatheque.local',
            ['ROLE_BIBLIOTHECAIRE']
        );

        $firstNames = [
            'Amine', 'Salma', 'Youssef', 'Sara', 'Omar',
            'Nour', 'Mehdi', 'Aya', 'Adam', 'Inès',
            'Hamza', 'Lina', 'Sami', 'Meryem', 'Anas',
            'Hiba', 'Rayan', 'Imane', 'Karim', 'Maya',
        ];

        $lastNames = [
            'El Amrani', 'Bennani', 'Alaoui', 'Idrissi',
            'Tazi', 'Berrada', 'El Fassi', 'Mansouri',
            'Chraibi', 'Lahlou',
        ];

        $adherents = [];
        $memberFormules = [];

        for ($i = 0; $i < 40; $i++) {

            $site = ($i % 2 === 0) ? $siteNord : $siteSud;
            $formule = $formules[$i % count($formules)];

            $user = $this->createUser(
                $manager,
                sprintf('membre%02d@mediatheque.local', $i + 1),
                ['ROLE_ADHERENT']
            );

            $adherent = (new Adherent())
                ->setNumeroCarte(sprintf('MED-2026-%04d', $i + 1))
                ->setNom($lastNames[$i % count($lastNames)])
                ->setPrenom($firstNames[$i % count($firstNames)])
                ->setTelephone(sprintf('+2126%08d', 10000000 + $i))
                ->setActif(true)
                ->setSite($site);

            // Synchronize the User <-> Adherent relationship.
            $user->setAdherent($adherent);

            $manager->persist($adherent);

            // Create an active subscription.
            $abonnement = (new Abonnement())
                ->setDateDebut($today->modify('-3 months'))
                ->setDateFin($today->modify('+9 months'))
                ->setFormule($formule);

            $adherent->addAbonnement($abonnement);

            $manager->persist($abonnement);

            $adherents[] = $adherent;
            $memberFormules[] = $formule;
        }

        // -------------------------------------------------
        // 7. Current loans: 25
        // -------------------------------------------------

        for ($i = 0; $i < 25; $i++) {

            // The first five editions have all their copies borrowed.
            $editionIndex = intdiv($i, 5);
            $copyIndex = $i % 5;

            $copy = $copiesByEdition[$editionIndex][$copyIndex];
            $adherent = $adherents[$i];

            $duration = $memberFormules[$i]->getDureeEmpruntJours();

            $borrowDate = $today->modify('-' . (8 + ($i % 18)) . ' days');
            $dueDate = $borrowDate->modify('+' . $duration . ' days');

            $emprunt = (new Emprunt())
                ->setDateEmprunt($borrowDate)
                ->setDateRetourPrevue($dueDate)
                ->setDateRetourEffective(null)
                ->setNbProlongations($i % 2)
                ->setStatut('EN_COURS')
                ->setSiteEmprunt($copy->getSite());

            $adherent->addEmprunt($emprunt);
            $copy->addEmprunt($emprunt);

            $copy->setStatut('EMPRUNTE');

            $manager->persist($emprunt);
        }

        // -------------------------------------------------
        // 8. Historical loans: 40
        // -------------------------------------------------

        for ($i = 0; $i < 40; $i++) {

            // Use editions 5 to 12 for historical loans.
            $editionIndex = 5 + intdiv($i, 5);
            $copyIndex = $i % 5;

            $copy = $copiesByEdition[$editionIndex][$copyIndex];

            $memberIndex = ($i + 25) % count($adherents);
            $adherent = $adherents[$memberIndex];

            $duration = $memberFormules[$memberIndex]->getDureeEmpruntJours();

            $borrowDate = $today->modify('-' . (60 + ($i % 25)) . ' days');
            $dueDate = $borrowDate->modify('+' . $duration . ' days');

            $daysLate = $i % 5;
            $returnDate = $dueDate->modify('+' . $daysLate . ' days');

            $damaged = ($i % 13 === 0);

            $emprunt = (new Emprunt())
                ->setDateEmprunt($borrowDate)
                ->setDateRetourPrevue($dueDate)
                ->setDateRetourEffective($returnDate)
                ->setNbProlongations(0)
                ->setStatut($damaged ? 'ABIME' : 'RETOURNE')
                ->setSiteEmprunt($copy->getSite());

            $adherent->addEmprunt($emprunt);
            $copy->addEmprunt($emprunt);

            $copy->setStatut($damaged ? 'ABIME' : 'DISPONIBLE');

            if ($damaged) {
                $copy->setEtatPhysique('ABIME');
            }

            // Some late or damaged returns generate a penalty.
            if ($damaged || ($daysLate > 0 && $i % 2 === 0)) {

                $motif = $damaged ? 'ABIME' : 'RETARD';

                $montant = $damaged
                    ? '50.00'
                    : number_format($daysLate * 2, 2, '.', '');

                $penalite = (new Penalite())
                    ->setMotif($motif)
                    ->setMontant($montant)
                    ->setDateCreation($returnDate);

                $emprunt->addPenalite($penalite);

                $manager->persist($penalite);
            }

            $manager->persist($emprunt);
        }

        // -------------------------------------------------
        // 9. Reservations: 10 waiting members
        // -------------------------------------------------

        for ($i = 0; $i < 10; $i++) {

            $memberIndex = 25 + $i;
            $adherent = $adherents[$memberIndex];

            // These editions currently have all copies borrowed.
            $edition = $editions[intdiv($i, 2)];

            $reservation = (new Reservation())
                ->setDateReservation($today->modify('-' . (10 - $i) . ' days'))
                ->setStatut('EN_ATTENTE')
                ->setEdition($edition)
                ->setSiteRetrait($adherent->getSite());

            $adherent->addReservation($reservation);

            $manager->persist($reservation);
        }

        // -------------------------------------------------
        // 10. Transfers between sites: 3 examples
        // -------------------------------------------------

        $transfersData = [
            [15, 'RECU'],
            [16, 'RECU'],
            [17, 'EN_TRANSIT'],
        ];

        foreach ($transfersData as [$editionIndex, $status]) {

            // Use an available copy not involved in our sample loans.
            $copy = $copiesByEdition[$editionIndex][0];

            $source = $copy->getSite();
            $destination = ($source === $siteNord) ? $siteSud : $siteNord;

            $transfer = (new Transfert())
                ->setDateDemande($today->modify('-8 days'))
                ->setDateExpedition($today->modify('-7 days'))
                ->setStatut($status)
                ->setExemplaire($copy)
                ->setSiteSource($source)
                ->setSiteDestination($destination);

            if ($status === 'RECU') {
                $transfer->setDateReception($today->modify('-6 days'));

                // Update the copy's location after receipt.
                $copy->setSite($destination);
            } else {
                // The copy is still at the source while in transit.
                $copy->setStatut('EN_TRANSIT');
            }

            $manager->persist($transfer);
        }

        // Save everything.
        $manager->flush();
    }

    private function createUser(
        ObjectManager $manager,
        string $email,
        array $roles
    ): User {
        $user = (new User())
            ->setEmail($email)
            ->setRoles($roles);

        $user->setPassword(
            $this->passwordHasher->hashPassword(
                $user,
                self::DEMO_PASSWORD
            )
        );

        $manager->persist($user);

        return $user;
    }
}
