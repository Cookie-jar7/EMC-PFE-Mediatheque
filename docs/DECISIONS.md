# Décisions de conception — Médiathèque

*Dernière mise à jour : 1 décembre 2026*

## 1. Deux éditions d'un même roman sont-elles la même œuvre ?

**Décision :** Oui, elles représentent la même œuvre, mais constituent deux éditions différentes.

Une œuvre peut avoir plusieurs éditions, chacune avec ses propres informations : ISBN, éditeur, langue et année de publication.

Cela permet d'éviter de répéter les informations générales d'une œuvre et de regrouper ses différentes éditions dans le catalogue.

## 2. Un adhérent peut-il réserver un document disponible uniquement dans l'autre site ?

**Décision :** Oui, un adhérent peut réserver un document disponible dans l'autre site.

Un bibliothécaire peut organiser son transfert vers le site choisi par l'adhérent.

Cela permet aux adhérents d'accéder aux documents disponibles dans l'ensemble du réseau.

## 3. Combien de temps un document réservé reste-t-il mis de côté une fois revenu ?

**Décision :** Un document réservé reste disponible au retrait pendant 72 heures.

Le délai commence lorsque le document est arrivé au site de retrait et que l'adhérent a été informé de sa disponibilité.

Passé ce délai, la réservation expire et le document peut être proposé au prochain adhérent dans la file d'attente.

## 4. Comment représenter les auteurs multiples, les traducteurs et les illustrateurs ?

**Décision :** J'utilise deux entités : `Contributeur` et `Contribution`.

Un contributeur représente une personne ayant participé à la création d'une œuvre. La contribution permet d'associer cette personne à une œuvre et de préciser son rôle (auteur, traducteur, illustrateur, etc.).

Une contribution peut également être liée à une édition particulière, notamment pour les traducteurs.

Cette solution permet de gérer plusieurs contributeurs sans ajouter de colonnes supplémentaires pour chaque rôle.

## 5. Que faire quand Open Library renvoie des données incomplètes ou différentes de celles du catalogue ?

**Décision :** Les données retournées par Open Library sont proposées au bibliothécaire avant leur intégration.

Les informations manquantes ne doivent pas remplacer les informations déjà présentes dans notre catalogue. En cas de différence, le bibliothécaire peut vérifier les données et choisir de conserver ou de modifier les informations existantes.

Cela permet d'utiliser l'API pour faciliter la création des fiches sans perdre le contrôle sur les données du catalogue.
