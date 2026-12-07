# Esprit-PIDEV-2A3-2026-TUNIQUEST

Plateforme web de réservation de ressources touristiques (guides, véhicules, équipements) en Tunisie, développée à **Esprit School of Engineering – Tunisia**.
PIDEV – 2ème année du cycle ingénieur – Année universitaire 2026-2027.
Technologies : PHP (MVC, POO, PDO), MySQL, JavaScript.

## Table des matières

- [Description](#description)
- [Fonctionnalités](#fonctionnalités)
- [Architecture](#architecture)
- [Installation](#installation)
- [Utilisation](#utilisation)
- [Contribution](#contribution)
- [Licence](#licence)

## Description

**TUNIQUEST** permet aux visiteurs de consulter un catalogue de ressources touristiques et de les réserver sur un créneau donné.
Les administrateurs gèrent le catalogue, valident ou refusent les réservations et suivent les paiements depuis un back-office.

**Problème résolu :** éviter les doubles réservations et les dépassements de stock, en appliquant des règles métiers strictes sur chaque créneau.

Ce dépôt contient le module **Ressources et Réservations** (branche `module-reservation-resource`).

## Fonctionnalités

- **CRUD des ressources** (back-office) : ajout, modification, suppression, liste.
- **CRUD des réservations** :
  - Front-office : réserver, consulter ses réservations, modifier, annuler, supprimer.
  - Back-office : lister, accepter, refuser, annuler, modifier, supprimer.
- **Jointure** entre `reservations`, `resources` et `users` (clés étrangères et requêtes `JOIN`).
- **Validation des formulaires** : JavaScript (`validation.js`) et PHP (contrôleurs), avec protection CSRF.
- **Règles métiers** :
  - La quantité réservée sur un créneau ne peut pas dépasser le stock disponible.
  - Une réservation bloque la place pendant 5 minutes en attente de paiement, puis expire et libère le stock.
  - Un utilisateur ne peut pas réserver la même ressource sur deux créneaux qui se chevauchent.
  - Durée d'une réservation : de 30 minutes à 14 jours, pas de date dans le passé, pas plus d'un an à l'avance.
  - Une ressource avec des réservations actives ne peut pas être supprimée, et son stock ne peut pas descendre sous le pic déjà réservé.

## Architecture

Architecture **MVC** en **programmation orientée objet**, avec **PDO** (requêtes préparées) pour la base de données.

```
controllers/   Contrôleurs (ResourceController, ReservationController, ...)
models/        Modèles PDO (Model, Resource, Reservation, User, ...)
views/         Templates (back-office Rhombus, front-office Montana)
routes.php     Table des routes (page => contrôleur, action)
index.php      Point d'entrée (front controller)
yalladev_db.sql  Script de création de la base de données
```

## Installation

1. Clonez le repository :

```bash
git clone https://github.com/taz-devp/Esprit-PIDEV-2A3-2026-TUNIQUEST.git
cd Esprit-PIDEV-2A3-2026-TUNIQUEST
git checkout module-reservation-resource
```

2. Démarrez MySQL (par exemple avec XAMPP ou WAMP).
3. Importez la base de données :
   * Créez une base nommée `yalladev_db`.
   * Importez le fichier `yalladev_db.sql` (phpMyAdmin ou ligne de commande) :

```bash
mysql -u root -p yalladev_db < yalladev_db.sql
```

4. Vérifiez les paramètres de connexion dans `models/Model.php` (hôte `localhost`, utilisateur `root`, mot de passe vide par défaut).
5. Lancez le serveur PHP :

```bash
php -S localhost:8000
```

## Utilisation

### Prérequis

* [PHP 8.x](https://www.php.net/downloads) avec l'extension `pdo_mysql`
* MySQL ou MariaDB
* Un navigateur web récent

### Accès à l'application

* **Front-office** : http://localhost:8000/index.php?page=home
* **Back-office** : http://localhost:8000/index.php?page=dashboard (après connexion en administrateur)

### Compte administrateur par défaut

* **Email** : `admin@tuniquest.tn`
* **Mot de passe** : `Admin@123` (à changer après la première connexion)

### Scénario de test rapide

1. En administrateur, ajoutez une ressource (page `resources`).
2. En utilisateur, réservez cette ressource depuis le catalogue (`rooms`).
3. Consultez et modifiez la réservation dans `my-reservations`.
4. En administrateur, acceptez ou refusez la réservation (page `reservations`).

## Contribution

Les contributions sont les bienvenues.

1. Forkez le projet ou créez une branche à partir de `main` :

```bash
git checkout -b feature/ma-fonctionnalite
```

2. Faites vos modifications puis validez-les avec un message clair :

```bash
git add .
git commit -m "feat: description de la modification"
```

3. Poussez la branche :

```bash
git push origin feature/ma-fonctionnalite
```

4. Ouvrez une **Pull Request** vers `main`.

Le suivi des tâches se fait dans le GitHub Project **Sprint CRUD**.

## Licence

Ce projet est réalisé dans un cadre pédagogique à **Esprit School of Engineering**.
Il est distribué sous licence [MIT](https://opensource.org/licenses/MIT).
