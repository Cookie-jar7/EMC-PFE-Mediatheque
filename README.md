# Réseau de médiathèques

Application web de gestion d'un réseau de deux médiathèques, réalisée dans le cadre du **PFE Challenge EMC — Sujet 4 : Gestion d'un réseau de médiathèques**.

Dépôt : <https://github.com/Cookie-jar7/EMC-PFE-Mediatheque>

## Objectif

L'application couvre le catalogue de documents, les adhérents et leurs abonnements, ainsi que le cycle de circulation des exemplaires entre les deux sites : prêts, retours, prolongations, réservations, pénalités et transferts.

## Stack technique

- PHP 8.2 ou supérieur (développé et vérifié avec PHP 8.5)
- Symfony 7.4
- MySQL 8.0
- Doctrine ORM et Doctrine Migrations
- Twig et Symfony Forms
- PHPUnit pour les tests automatisés
- Docker Compose pour le serveur MySQL de développement

## Fonctionnalités réalisées

### Catalogue et adhérents

- Gestion des deux sites de la médiathèque.
- Gestion des adhérents et des formules d'abonnement.
- Catalogue organisé en `Oeuvre`, `Edition` et `Exemplaire`.
- Catégories et contributeurs (auteurs, traducteurs, illustrateurs, etc.)
- Gestion des exemplaires physiques et de leur site de rattachement.

### Circulation

- Création d'un prêt après vérification de l'adhérent, de son abonnement, de la disponibilité de l'exemplaire et du nombre de prêts simultanés autorisé.
- Retour d'un exemplaire et calcul d'une pénalité en cas de retard.
- Prolongation lorsqu'aucune réservation n'attend l'édition.
- Réservations avec file d'attente FIFO : le premier adhérent en attente est servi en priorité.
- Mise de côté d'un exemplaire pendant 72 heures lorsqu'il est prêt à être retiré.
- Transfert d'un exemplaire entre les deux sites, de la demande jusqu'à la réception.
- Signalement des exemplaires perdus ou abîmés et création d'une pénalité associée.

Les règles métier sont regroupées dans les services de `src/Service` et appelées par les contrôleurs.

## Modèle de données

Les principales entités Doctrine sont :

`Site`, `User`, `Adherent`, `FormuleAbonnement`, `Abonnement`, `Categorie`, `Oeuvre`, `Edition`, `Contributeur`, `Contribution`, `Exemplaire`, `Emprunt`, `Reservation`, `Penalite` et `Transfert`.

La relation plusieurs-à-plusieurs entre `Oeuvre` et `Categorie` est représentée par la table de jointure Doctrine `oeuvre_categorie` ; elle ne nécessite pas une entité PHP supplémentaire.

Les choix de conception et les hypothèses métier sont détaillés dans :

- [`docs/MODELE.md`](docs/MODELE.md)
- [`docs/DECISIONS.md`](docs/DECISIONS.md)

## Données de démonstration

Les fixtures Doctrine créent notamment :

- 2 sites ;
- 3 formules d'abonnement ;
- 8 catégories ;
- 30 œuvres avec 2 éditions chacune ;
- 5 exemplaires par édition, soit environ 300 exemplaires ;
- 40 adhérents ;
- des prêts en cours et historiques, des réservations, des transferts et des pénalités.

## Installation locale

### Prérequis

- PHP 8.2+ avec les extensions utilisées par Symfony et Doctrine, notamment `pdo_mysql`, `intl`, `mbstring` et `ctype` ;
- Composer ;
- Docker et Docker Compose.

### Démarrage

Depuis la racine du projet :

```bash
composer install
cp .env.example .env
docker compose up -d database
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
```

Le fichier `.env` contient les paramètres locaux de connexion. Les valeurs de `.env.example` sont des valeurs de développement à remplacer si nécessaire.

Pour démarrer Symfony avec Symfony CLI :

```bash
symfony server:start
```

Ou, sans Symfony CLI :

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

L'application est alors accessible à l'adresse <http://127.0.0.1:8000>.

> **Attention :** `doctrine:fixtures:load` purge les données de la base ciblée avant de charger les fixtures. Ne l'exécutez pas sur une base contenant des données à conserver.

## Tests automatisés

Les tests utilisent une base séparée nommée `mediatheque_test` afin de ne pas modifier les données de développement.

Le fichier `.env.test` doit pointer vers la base `mediatheque` dans `DATABASE_URL` ; la configuration de test ajoute le suffixe `_test`.

Créer la base de test et autoriser l'utilisateur MySQL de l'application :

```bash
docker compose exec database sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "CREATE DATABASE IF NOT EXISTS mediatheque_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON mediatheque_test.* TO '\''$MYSQL_USER'\''@'\''%'\'';"'
```

Créer son schéma et charger les fixtures :

```bash
php bin/console --env=test doctrine:migrations:migrate --no-interaction
php bin/console --env=test doctrine:fixtures:load --no-interaction
```

Lancer les tests :

```bash
php bin/phpunit
```

Les tests d'intégration couvrent notamment les prêts, les retours tardifs, les réservations, les incidents et les transferts. Certains scénarios peuvent être ignorés si les données de fixtures nécessaires ne sont pas disponibles.

## État d'avancement par niveau du challenge

| Niveau | État | Détails |
|---|---|---|
| 1 — Modéliser | Réalisé | Modèle Doctrine, migration, fixtures de démonstration et CRUD principaux. |
| 2 — Règles métier | En grande partie réalisé | Services de circulation et tests automatisés ; quelques scénarios restent à consolider. |
| 3 — En faire un produit | Partiel | Pages CRUD et actions de circulation intégrées. L'authentification complète, les espaces adhérents, la recherche catalogue et les tableaux de bord restent à finaliser. |
| 4 — API externe | À faire | L'intégration Open Library par ISBN n'est pas encore implémentée. |
| 5 — Livrer | Partiel | Docker Compose démarre MySQL ; PHP/Symfony s'exécute sur la machine hôte. Un déploiement complet de l'application en conteneurs et un guide `INSTALL.md` restent à réaliser. |

## Limites connues et prochaines étapes

- Finaliser l'authentification et la protection des routes selon les rôles (adhérent, bibliothécaire, administrateur).
- Compléter l'espace adhérent, la recherche publique du catalogue et les statistiques demandées.
- Intégrer l'API Open Library pour la saisie et l'import ISBN.
- Compléter le déploiement Docker et le guide d'installation sur une machine propre.
- Étendre les tests aux cas limites et aux règles restantes.

