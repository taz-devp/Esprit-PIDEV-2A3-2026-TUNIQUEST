# TuniQuest : module Itinéraires et Préférences

Un site pour choisir un voyage en Tunisie selon ses envies et son budget. Le voyageur répond à 3 questions, obtient un profil, puis consulte des itinéraires jour par jour.

Ce dépôt contient ma partie de **TuniQuest**, une plateforme de tourisme réalisée en équipe (Yalla Dev) à Esprit. Il fonctionne seul, sans les modules des autres membres.

## Fonctionnalités

### Site public
- **Préférences** : quiz en 3 questions (décor, envie, budget), liste des profils, favoris pour les utilisateurs connectés.
- **Itinéraires** : recherche par titre, région ou étape, filtres par profil et par durée.
- **Carnet de voyage** : programme jour par jour, budget selon le nombre de voyageurs, dates calculées à partir du départ, export vers un calendrier (`.ics`), impression.
- **Destinations** : carte, filtres et comparaison de 2 ou 3 destinations.
- Prix affichés en TND, EUR ou USD.

### Back office (administrateur)
- Ajout, modification, suppression et recherche des itinéraires et des profils.
- Gestion des destinations et des points d'intérêt.
- Statistiques par profil, durée et budget, avec export CSV.
- Utilisateurs, messages de contact et QR code du site.

| Itinéraires | Carnet de voyage |
|---|---|
| ![Itinéraires](docs/itineraires.jpg) | ![Carnet](docs/carnet.jpg) |

| Règle du budget | Statistiques |
|---|---|
| ![Budget](docs/budget.jpg) | ![Statistiques](docs/statistiques.jpg) |

## Technologies

PHP 8.1 ou plus (MVC, sans framework), MySQL / MariaDB avec PDO, JavaScript, HTML et CSS. Modèles graphiques : Montana (Colorlib) pour le site, Rhombus (ThemeWagon) pour le back office. Carte : Leaflet et OpenStreetMap.

## Installation avec XAMPP

1. Placer le dossier `tuniquest` dans `C:\xampp\htdocs\tuniquest_voyages\`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. Ouvrir <http://localhost/tuniquest_voyages/tuniquest/>.

La base `tuniquest_voyages` se crée au premier lancement. Pour repartir de zéro, importer `database/tuniquest_voyages.sql` dans phpMyAdmin (attention : les données actuelles sont effacées).

Si MySQL a un mot de passe, le modifier dans `core/config.php`.

### Comptes de démonstration

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@tuniquest.tn` | `Admin@1234` |
| Utilisateur | `user@tuniquest.tn` | `User@1234` |

À changer avant toute mise en ligne.

## Base de données

```mermaid
erDiagram
    preference ||--o{ trip : contient
    preference ||--o{ preference_favorite : recoit
    users ||--o{ preference_favorite : ajoute
    destination ||--o{ point_interet : possede

    preference {
        int id PK
        string label
        decimal default_budget
        text interests
        string language
    }
    trip {
        int id PK
        int preference_id FK
        string title
        int duration
        string region
        text stops
    }
    preference_favorite {
        int user_id PK, FK
        int preference_id PK, FK
    }
    destination {
        int id PK
        string nom
        decimal prix_moyen
    }
    point_interet {
        int id PK
        int id_destination FK
        string nom
        decimal prix_entree
    }
```

Autres tables : `user_history`, `login_attempts` et `contact_messages`.

## Règles métier

| Règle | Où |
|---|---|
| Coût estimé = durée × 80 TND par personne | `Trip::DAILY_COST` |
| Le coût ne dépasse pas le budget maximum du profil | `Trip::validate()` et `planner-validation.js` |
| Durée entre 1 et 30 jours | `Trip::validate()` et `planner-validation.js` |
| Pas deux itinéraires avec le même titre et la même région | `Trip::exists()` |
| Pas deux profils avec le même nom | `Preference::exists()` |
| Supprimer un profil supprime ses itinéraires | clé étrangère `ON DELETE CASCADE` |
| Une destination qui a des points d'intérêt ne se supprime pas | `AdminDestinationController::delete()` |

## Sécurité

- Requêtes préparées avec PDO et échappement HTML à l'affichage.
- Formulaires du module contrôlés en JavaScript puis en PHP, avec un jeton CSRF.
- Back office réservé à l'administrateur.
- Mots de passe hachés, 8 caractères minimum avec une lettre, un chiffre et un symbole.
- Connexion bloquée 15 minutes après 5 essais faux ; code par e-mail (2FA) en option.

## Structure

```
index.php             accueil, contact, comptes, administration
planner.php           itinéraires et préférences
destinations.php      destinations et points d'intérêt
modules/travel/
  controllers/        PlannerController, AdminPlannerController, AdminPreferenceController...
  models/             Trip, Preference, Destination, PointInteret
  views/              front (site) et back (back office)
controllers/, models/, views/   comptes, contact, tableau de bord, statistiques
core/                 connexion à la base, session, menus, images
public/js/planner.js              quiz, filtres, budget, calendrier
public/js/planner-validation.js   contrôle des formulaires
database/tuniquest_voyages.sql    tables et contenu de départ
```

### Pages principales

| Page | Adresse |
|---|---|
| Itinéraires | `planner.php` |
| Préférences et quiz | `planner.php?c=planner&a=preferences` |
| Gestion des itinéraires | `planner.php?c=admin_planner` |
| Gestion des préférences | `planner.php?c=admin_preference` |
| Statistiques | `index.php?page=statistics` |

## Auteur

**AYOUB AROUA**, étudiant à Esprit, équipe Yalla Dev.

Photos : Wikimedia Commons. Les auteurs et les licences sont sur la page `index.php?page=credits`, à conserver.
