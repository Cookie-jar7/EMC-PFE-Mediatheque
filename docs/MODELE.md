
# Modèle de données — Gestion d'un réseau de médiathèques

## 1. Présentation

L'application permet de gérer un réseau de deux médiathèques. Elle couvre la gestion du catalogue, des adhérents, des abonnements, des prêts, des réservations, des pénalités et des transferts entre les deux sites.

Le catalogue repose sur trois niveaux :

- Oeuvre : représente le contenu intellectuel d'un document.
- Edition : représente une publication particulière d'une oeuvre.
- Exemplaire : représente une copie physique d'une édition, disponible dans un site.

## 2. Entités

### Réseau et adhérents

- **Site** : représente une médiathèque du réseau.
- **User** : gère l'authentification et les rôles des utilisateurs.
- **Adherent** : représente un membre de la médiathèque.
- **FormuleAbonnement** : définit les conditions d'un abonnement (durée de prêt, nombre de prêts autorisés, tarif).
- **Abonnement** : conserve les informations sur les abonnements des adhérents.

### Catalogue

- **Categorie** : permet de classer les oeuvres.
- **Oeuvre** : représente un document (livre, BD ou DVD).
- **Edition** : représente une édition particulière d'une oeuvre (ISBN, éditeur, langue, année de publication).
- **Contributeur** : représente un auteur, traducteur, illustrateur, etc.
- **Contribution** : associe un contributeur à une oeuvre, avec un rôle précis. Une contribution peut également être liée à une édition particulière.
- **Exemplaire** : représente une copie physique d'une édition, identifiée par un code-barres et rattachée à un site.

### Circulation

- **Emprunt** : représente un prêt effectué par un adhérent, avec ses dates de début, de retour prévu et de retour effectif.
- **Reservation** : représente une demande de réservation d'une édition par un adhérent.
- **Penalite** : représente une pénalité liée à un retard, un exemplaire perdu ou abîmé.
- **Transfert** : représente le déplacement d'un exemplaire entre deux sites.

## 3. Diagramme des relations

```mermaid
erDiagram
    SITE ||--o{ ADHERENT : rattachement
    SITE ||--o{ EXEMPLAIRE : stocke
    SITE ||--o{ EMPRUNT : site_emprunt
    SITE ||--o{ RESERVATION : retrait

    USER o|--o| ADHERENT : compte

    ADHERENT ||--o{ ABONNEMENT : possede
    FORMULE_ABONNEMENT ||--o{ ABONNEMENT : definit

    OEUVRE ||--o{ EDITION : possede
    OEUVRE }o--o{ CATEGORIE : classee_dans

    OEUVRE ||--o{ CONTRIBUTION : concerne
    EDITION o|--o{ CONTRIBUTION : precise
    CONTRIBUTEUR ||--o{ CONTRIBUTION : participe

    EDITION ||--o{ EXEMPLAIRE : possede

    ADHERENT ||--o{ EMPRUNT : effectue
    EXEMPLAIRE ||--o{ EMPRUNT : concerne

    ADHERENT ||--o{ RESERVATION : effectue
    EDITION ||--o{ RESERVATION : concerne
    EXEMPLAIRE o|--o{ RESERVATION : attribue

    EMPRUNT ||--o{ PENALITE : genere

    EXEMPLAIRE ||--o{ TRANSFERT : concerne
    SITE ||--o{ TRANSFERT : source
    SITE ||--o{ TRANSFERT : destination
    RESERVATION o|--o{ TRANSFERT : motive
```

## 4. Relations principales

| Relation | Cardinalité |
|---|---|
| Site - Adherent | OneToMany |
| Site - Exemplaire | OneToMany |
| User - Adherent | OneToOne (optionnel) |
| Adherent - Abonnement | OneToMany |
| FormuleAbonnement - Abonnement | OneToMany |
| Oeuvre - Edition | OneToMany |
| Oeuvre - Categorie | ManyToMany |
| Oeuvre - Contribution | OneToMany |
| Contributeur - Contribution | OneToMany |
| Edition - Contribution | OneToMany (optionnel côté contribution) |
| Edition - Exemplaire | OneToMany |
| Adherent - Emprunt | OneToMany |
| Exemplaire - Emprunt | OneToMany |
| Adherent - Reservation | OneToMany |
| Edition - Reservation | OneToMany |
| Emprunt - Penalite | OneToMany |
| Exemplaire - Transfert | OneToMany |

## 5. Principales règles métier

- Le nombre de prêts simultanés dépend de la formule d'abonnement de l'adhérent.
- La durée d'un prêt dépend également de sa formule.
- Les réservations sont traitées dans l'ordre chronologique.
- Lorsqu'un document est rendu, le premier adhérent en attente est prioritaire.
- Une prolongation est possible uniquement lorsqu'aucun adhérent n'attend le document.
- Les retards peuvent entraîner des pénalités.
- Les exemplaires perdus ou abîmés doivent être signalés.
- Les exemplaires peuvent être transférés entre les deux sites.

