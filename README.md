# TuniQuest

Developed at Esprit School of Engineering – Tunisia.
PIDEV – 2nd Year Engineering Program, Academic Year 2026–2027.
Tech: PHP (MVC), MySQL, JavaScript.

Plateforme de tourisme de l'équipe YallaDev : hôtels et restaurants, événements, services, voyages, défis et récompenses, avis.

## Installation (XAMPP)
1. Copier le dossier `tuniquest7` dans `C:\xampp\htdocs`.
2. Démarrer Apache et MySQL.
3. Ouvrir http://localhost/tuniquest7/ : la base de démonstration `tuniquest_demo` se crée toute seule au premier lancement.
4. Mot de passe MySQL différent : modifier seulement `core/config.php`.

## Base de démonstration et base normale
- `TQ_DB_NAME` dans `core/config.php` choisit la base : `tuniquest_demo` (déjà remplie, personnes et prix fictifs) ou `tuniquest` (vos données, créée avec `database/tuniquest.sql`).
- Remettre la démonstration à zéro, avec des dates recalculées à partir du jour même : importer `database/tuniquest_demo.sql` dans phpMyAdmin. La base `tuniquest` n'est pas touchée.

## Langues
- Bouton FR / EN dans l'en-tête du site et dans le menu du back office. Le choix est gardé dans le cookie `tq_lang`.
- Les pages sont écrites en français ; `core/lang.php` traduit la page terminée avec `lang/en.json`, sans Internet. `public/js/lang.js` traduit les textes créés en JavaScript.
- Un texte absent de `lang/en.json` reste en français : ajouter une ligne "texte français": "English text".

## Chatbot
Copier `chatbot/config.example.php` en `chatbot/config.local.php` et y mettre la clé Gemini. Ne jamais publier ce fichier.

Si la base `tuniquest` existe déjà avec vos données, importer une fois les scripts qui manquent : `database/ajout_voyage.sql` (Voyages) et
`database/ajout_challenges.sql` (Défis & Récompenses). `database/ajout_contenu.sql` est exécuté automatiquement par le site (une fois) et supprime les doublons
des profils et itinéraires, puis ajoute de nouveaux contenus. Les colonnes et tables manquantes se créent toutes seules.

## Comptes de test
| Rôle | Email | Mot de passe |
|---|---|---|
| Admin | admin@tuniquest.tn | Admin@1234 |
| Organisateur | orga@tuniquest.tn | User@1234 |
| Utilisateur | user@tuniquest.tn | User@1234 |
| Utilisateur 2 | sami@tuniquest.tn | User@1234 |

## Règles de la plateforme
| Catégorie | Réservation | Paiement |
|---|---|---|
| Hôtels | page de l'hôtel | oui (place bloquée 5 minutes) |
| Événements | page de l'événement | oui si le billet a un prix (5 minutes ; 24 h après une promotion depuis la liste d'attente) |
| Restaurants | page du restaurant | non, gratuit |
| Services | page du service | non, gratuit (le prix affiché est indicatif) |

Paiement de démonstration : carte `4242 4242 4242 4242`, date future, CVC quelconque. Le code à 6 chiffres part par e-mail :
il faut `config/mail.local.php` (page Administration > Configuration e-mail).

## Parties communes
- `core/header.php` + `core/menu.php` : en-tête du site (menu à gauche, logo au milieu, connexion à droite).
- `core/admin_sidebar.php` : menu du back office, le même dans tous les modules. Une case s'ouvre au clic et montre ses pages ; une page = une ligne dans `$tqMenu`.
- Page Statistiques : `index.php?page=statistics` (`models/Statistics.php`, `views/pages/statistics.php`, `public/css/statistics.css`) : période 3/6/12 mois, export CSV, impression.
- Itinéraires et profils : doublons retirés et nouveaux contenus ajoutés automatiquement une fois (`modules/travel/config/Database.php`).
- `core/images.php` : `tq_img()` affiche la photo de l'admin, sinon une vraie photo de `public/images/photos/` choisie d'après le titre. Auteurs et licences : `core/photo_credits.php`, page `index.php?page=credits` (à garder, les licences le demandent).
- `core/currency.php` : prix du site en TND, EUR ou USD (`config/currency.php`) ; le back office et le paiement restent en dinars.
- Les tables des Défis sont créées automatiquement si elles manquent dans la base.

## Règle du mot de passe
8 caractères minimum, avec au moins une lettre, un chiffre et un symbole.
Elle s'applique à l'inscription, au changement et à la réinitialisation ; les anciens mots de passe restent valables pour se connecter.
Code : `passwordError()` dans `helpers.php` (serveur) et `PASSWORD_RULES` dans `views/assets/js/validation.js` (navigateur).

Connexion : après 5 mots de passe faux, le compte est bloqué 15 minutes pour cette adresse IP (`User::loginWait()`).

## Stock
Les places libres se calculent sur les dates demandées (`Reservation::reservedQty()`) : une réservation terminée ne bloque plus rien.

## Défis
Participer → envoyer une preuve → l'admin valide (page Participations) → points → échange contre un code de récompense.
Niveaux : `Participation::NIVEAUX`. Un défi avec des participants se désactive, il ne se supprime pas.

## Rôles
- **Organisateur** : seul à publier, modifier et supprimer des services (uniquement les siens).
- **Utilisateur** : consulte, réserve et donne un avis.
- **Administrateur** : valide les services signalés, gère les catégories, nomme les organisateurs (page Utilisateurs), et gère les défis et récompenses.

## Structure
| Module | Entrée | Code |
|---|---|---|
| Utilisateurs, réservations, hôtels, restaurants | index.php | controllers, models, views |
| Services (ex-Marketplace) | marketplace.php, marketplace_admin.php | modules/marketplace |
| Événements | events.php | modules/events |
| Avis et signalements | reviews.php | modules/reviews |
| Destinations et points d’intérêt | destinations.php | modules/travel |
| Planification et préférences | planner.php | modules/travel |
| Défis et récompenses | challenges.php | modules/challenges, public/js/challenges.js, public/css/challenges.css |
| Commun | — | core (config, session, menu) |

## Choix d'intégration
- Une seule base et une seule table `users` ; un seul login (`index.php?page=login`).
- La vue SQL `experiences` réunit services, événements, hôtels et restaurants, pour que le module Avis les note tous.
  Identifiant = id d'origine x 10 + type (1 service, 2 événement, 3 hôtel, 4 restaurant).
- Dans le code et la base, un service s'appelle toujours `annonce`.
- Un billet d'événement annulé après paiement doit être remboursé manuellement.

## Secrets
`modules/events/config/mail.php` est une copie de l'exemple : ne jamais publier un vrai mot de passe SMTP.

## Google et Facebook
`models/SocialLogin.php` + `UserController::social()`. Clés dans `config/social.local.php` (modèle dans `config/social.php`).
Sans clés, le bouton ouvre sur localhost une page qui donne les étapes et l'adresse de retour à copier.
Un email déjà inscrit doit se connecter une fois avec son mot de passe avant d'être relié.

## Réservation d'événement
Page « Ma réservation » (`events.php?c=registration&a=ticket`) : QR code, PDF, puis choix « Payer en ligne » ou « Payer sur place ».
Sur place : le bouton « Argent reçu » de la page des inscrits enregistre le paiement ; avant, la somme ne compte pas dans les revenus.
