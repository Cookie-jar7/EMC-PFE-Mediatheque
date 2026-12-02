<?php

namespace App\Service;

use App\Entity\Abonnement;
use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Exemplaire;
use App\Entity\Penalite;
use App\Entity\Reservation;
use App\Entity\Transfert;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class EmpruntService
{
    private const PENALITE_PAR_JOUR = 0.50;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Create a loan after checking the member's subscription
     * and the availability of the physical copy.
     */
    public function emprunter(int $adherentId, int $exemplaireId): Emprunt
    {
        return $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($adherentId, $exemplaireId): Emprunt {

                $adherent = $em->find(Adherent::class, $adherentId);

                if (!$adherent || !$adherent->isActif()) {
                    throw new \DomainException('Adhérent introuvable ou inactif.');
                }

                // Lock the copy to prevent two simultaneous loans.
                $exemplaire = $em->find(
                    Exemplaire::class,
                    $exemplaireId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$exemplaire) {
                    throw new \DomainException('Exemplaire introuvable.');
                }

                if ($exemplaire->getStatut() !== 'DISPONIBLE') {
                    throw new \DomainException('Cet exemplaire n’est pas disponible.');
                }

                if (!$exemplaire->getSite()) {
                    throw new \DomainException('Cet exemplaire n’est associé à aucun site.');
                }

                // Find the member's currently valid subscription.
                $abonnement = $this->findAbonnementActif($em, $adherent);

                if (!$abonnement || !$abonnement->getFormule()) {
                    throw new \DomainException('Aucun abonnement valide.');
                }

                $formule = $abonnement->getFormule();

                // Count the member's current loans.
                $nombreEmprunts = $em->getRepository(Emprunt::class)->count([
                    'adherent' => $adherent,
                    'statut' => 'EN_COURS',
                ]);

                if ($nombreEmprunts >= $formule->getMaxEmpruntsSimultanes()) {
                    throw new \DomainException('La limite de prêts simultanés est atteinte.');
                }

                // Defensive check: a copy must not have two active loans.
                $empruntExistant = $em->getRepository(Emprunt::class)->findOneBy([
                    'exemplaire' => $exemplaire,
                    'statut' => 'EN_COURS',
                ]);

                if ($empruntExistant) {
                    throw new \DomainException('Cet exemplaire possède déjà un prêt en cours.');
                }

                $dateEmprunt = new \DateTimeImmutable();
                $duree = $formule->getDureeEmpruntJours();

                if ($duree <= 0) {
                    throw new \DomainException('La durée de prêt de cette formule est invalide.');
                }

                $dateRetourPrevue = $dateEmprunt->modify("+{$duree} days");

                $emprunt = (new Emprunt())
                    ->setDateEmprunt($dateEmprunt)
                    ->setDateRetourPrevue($dateRetourPrevue)
                    ->setDateRetourEffective(null)
                    ->setNbProlongations(0)
                    ->setStatut('EN_COURS')
                    ->setAdherent($adherent)
                    ->setExemplaire($exemplaire)
                    ->setSiteEmprunt($exemplaire->getSite());

                $exemplaire->setStatut('EMPRUNTE');

                $em->persist($emprunt);

                return $emprunt;
            }
        );
    }

    /**
     * Return a borrowed copy and apply a late penalty when necessary.
     */
    public function retourner(
        int $empruntId,
        ?\DateTimeImmutable $dateRetour = null
    ): Emprunt {
        return $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($empruntId, $dateRetour): Emprunt {

                $emprunt = $em->find(
                    Emprunt::class,
                    $empruntId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$emprunt || $emprunt->getStatut() !== 'EN_COURS') {
                    throw new \DomainException('Prêt introuvable ou déjà terminé.');
                }

                $dateRetour ??= new \DateTimeImmutable();

                $exemplaireId = $emprunt->getExemplaire()->getId();

                $exemplaire = $em->find(
                    Exemplaire::class,
                    $exemplaireId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$exemplaire) {
                    throw new \DomainException('Exemplaire introuvable.');
                }

                $emprunt->setDateRetourEffective($dateRetour);
                $emprunt->setStatut('RETOURNE');

                // Calculate the number of late days using calendar days.
                $datePrevue = $emprunt->getDateRetourPrevue()->setTime(0, 0);
                $dateEffective = $dateRetour->setTime(0, 0);

                if ($dateEffective > $datePrevue) {
                    $joursRetard = (int) $datePrevue->diff($dateEffective)->format('%a');

                    $montant = number_format(
                        $joursRetard * self::PENALITE_PAR_JOUR,
                        2,
                        '.',
                        ''
                    );

                    $penalite = (new Penalite())
                        ->setMotif('RETARD')
                        ->setMontant($montant)
                        ->setDateCreation($dateRetour);

                    $emprunt->addPenalite($penalite);
                    $em->persist($penalite);
                }

                // The copy is available until the reservation queue is checked.
                $exemplaire->setStatut('DISPONIBLE');

                $this->servirProchaineReservation($em, $exemplaire, $dateRetour);

                return $emprunt;
            }
        );
    }

    /**
     * Extend a loan if nobody is waiting for its edition.
     */
    public function prolonger(int $empruntId): Emprunt
    {
        return $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($empruntId): Emprunt {

                $emprunt = $em->find(
                    Emprunt::class,
                    $empruntId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$emprunt || $emprunt->getStatut() !== 'EN_COURS') {
                    throw new \DomainException('Prêt introuvable ou déjà terminé.');
                }

                $adherent = $emprunt->getAdherent();
                $exemplaire = $emprunt->getExemplaire();

                if (!$adherent || !$exemplaire || !$adherent->isActif()) {
                    throw new \DomainException('Adhérent ou exemplaire invalide.');
                }

                $abonnement = $this->findAbonnementActif($em, $adherent);

                if (!$abonnement || !$abonnement->getFormule()) {
                    throw new \DomainException('Aucun abonnement valide.');
                }

                $edition = $exemplaire->getEdition();

                if (!$edition) {
                    throw new \DomainException('Edition introuvable.');
                }

                // A pending reservation blocks renewal.
                $reservationsEnAttente = $em->getRepository(Reservation::class)->count([
                    'edition' => $edition,
                    'statut' => 'EN_ATTENTE',
                ]);

                if ($reservationsEnAttente > 0) {
                    throw new \DomainException(
                        'Impossible de prolonger : un adhérent attend cette édition.'
                    );
                }

                $duree = $abonnement->getFormule()->getDureeEmpruntJours();

                if ($duree <= 0) {
                    throw new \DomainException('Durée de prolongation invalide.');
                }

                $nouvelleDateRetour = $emprunt
                    ->getDateRetourPrevue()
                    ->modify("+{$duree} days");

                $emprunt
                    ->setDateRetourPrevue($nouvelleDateRetour)
                    ->setNbProlongations(($emprunt->getNbProlongations() ?? 0) + 1);

                return $emprunt;
            }
        );
    }

    /**
 * Convert a ready reservation into an actual loan.
 */
    public function retirerReservation(int $reservationId): Emprunt
    {
        return $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $em) use ($reservationId): Emprunt {

                $reservation = $em->find(
                    Reservation::class,
                    $reservationId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$reservation || $reservation->getStatut() !== 'PRETE_A_RETIRER') {
                    throw new \DomainException('Réservation introuvable ou non disponible.');
                }

                $now = new \DateTimeImmutable();

                if (!$reservation->getDateExpirationRetrait()
                    || $now >= $reservation->getDateExpirationRetrait()) {
                    throw new \DomainException('Le délai de retrait est dépassé.');
                }

                $adherent = $reservation->getAdherent();
                $exemplaire = $reservation->getExemplaireAttribue();

                if (!$adherent || !$adherent->isActif() || !$exemplaire) {
                    throw new \DomainException('Adhérent ou exemplaire invalide.');
                }

                $em->lock($adherent, LockMode::PESSIMISTIC_WRITE);
                $em->lock($exemplaire, LockMode::PESSIMISTIC_WRITE);

                if ($exemplaire->getStatut() !== 'RESERVE') {
                    throw new \DomainException('Cet exemplaire n’est plus réservé.');
                }

                $abonnement = $this->findAbonnementActif($em, $adherent);

                if (!$abonnement || !$abonnement->getFormule()) {
                    throw new \DomainException('Aucun abonnement valide.');
                }

                $formule = $abonnement->getFormule();

                $nombreEmprunts = $em->getRepository(Emprunt::class)->count([
                    'adherent' => $adherent,
                    'statut' => 'EN_COURS',
                ]);

                if ($nombreEmprunts >= $formule->getMaxEmpruntsSimultanes()) {
                    throw new \DomainException('La limite de prêts simultanés est atteinte.');
                }

                $duree = $formule->getDureeEmpruntJours();

                if ($duree <= 0) {
                    throw new \DomainException('Durée de prêt invalide.');
                }

                $emprunt = (new Emprunt())
                    ->setDateEmprunt($now)
                    ->setDateRetourPrevue($now->modify("+{$duree} days"))
                    ->setDateRetourEffective(null)
                    ->setNbProlongations(0)
                    ->setStatut('EN_COURS')
                    ->setAdherent($adherent)
                    ->setExemplaire($exemplaire)
                    ->setSiteEmprunt($exemplaire->getSite());

                $exemplaire->setStatut('EMPRUNTE');
                $reservation->setStatut('RETIREE');

                $em->persist($emprunt);

                return $emprunt;
            }
        );
    }

    /**
     * Find a subscription valid today.
     */
    private function findAbonnementActif(
        EntityManagerInterface $em,
        Adherent $adherent
    ): ?Abonnement {
        return $em->createQueryBuilder()
            ->select('a', 'f')
            ->from(Abonnement::class, 'a')
            ->join('a.formule', 'f')
            ->where('a.adherent = :adherent')
            ->andWhere('a.dateDebut <= :today')
            ->andWhere('a.dateFin >= :today')
            ->setParameter('adherent', $adherent)
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->orderBy('a.dateFin', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Serve the oldest waiting reservation for the returned edition.
     */
    private function servirProchaineReservation(
        EntityManagerInterface $em,
        Exemplaire $exemplaire,
        \DateTimeImmutable $dateRetour
    ): void {
        $edition = $exemplaire->getEdition();

        $reservation = $em->createQueryBuilder()
            ->select('r')
            ->from(Reservation::class, 'r')
            ->where('r.edition = :edition')
            ->andWhere('r.statut = :statut')
            ->setParameter('edition', $edition)
            ->setParameter('statut', 'EN_ATTENTE')
            ->orderBy('r.dateReservation', 'ASC')
            ->addOrderBy('r.id', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$reservation) {
            return;
        }

        $siteActuel = $exemplaire->getSite();
        $siteRetrait = $reservation->getSiteRetrait();

        if (!$siteActuel || !$siteRetrait) {
            throw new \DomainException('Site de transfert ou de retrait manquant.');
        }

        if ($siteActuel->getId() === $siteRetrait->getId()) {

            // The copy is already at the member's chosen site.
            $reservation
                ->setExemplaireAttribue($exemplaire)
                ->setDateMiseDeCote($dateRetour)
                ->setDateExpirationRetrait($dateRetour->modify('+72 hours'))
                ->setStatut('PRETE_A_RETIRER');

            $exemplaire->setStatut('RESERVE');

            return;
        }

        // The first member is at another site: request a transfer.
        $transfert = (new Transfert())
            ->setDateDemande($dateRetour)
            ->setStatut('DEMANDE')
            ->setExemplaire($exemplaire)
            ->setSiteSource($siteActuel)
            ->setSiteDestination($siteRetrait)
            ->setReservationLiee($reservation);

        // Prevent the copy from being loaned while awaiting transfer.
        $exemplaire->setStatut('RESERVE');

        $reservation->setStatut('TRANSFERT_EN_COURS');

        $em->persist($transfert);
    }
}
