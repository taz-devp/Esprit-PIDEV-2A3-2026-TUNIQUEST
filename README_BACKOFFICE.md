# Back-office TUNIQUEST — intégration du template Rhombus (Atelier Intégration Template, Partie 2)

Pattern du guide : partials réutilisables + `views/layout.php` + `Controller::render()`.

| Guide                         | Projet                                                        |
|-------------------------------|---------------------------------------------------------------|
| partials/head.php             | views/partials/head.php (+ ouvre <body>)                      |
| partials/sidebar.php          | views/partials/sidebar.php ($currentPage -> lien actif)       |
| partials/header.php           | views/partials/header.php                                     |
| partials/footer.php           | views/partials/footer.php                                     |
| partials/scripts.php          | views/partials/script.php (+ $extraScripts par page)          |
| layout.php                    | views/layout.php (mode 'back' = Rhombus, mode 'front' = Montana) |
| Controller + render()         | controllers/controller.php (charge $authUser pour sidebar/header) |
| Dashboard                     | controllers/DashboardController.php + views/pages/dashboard.php + route `dashboard` |

Test : `php -S localhost:8000` dans ce dossier, importer `yalladev_db.sql`, puis
http://localhost:8000/index.php?page=dashboard (après connexion).

Assets Rhombus : `views/assets/css/rhombus.css` (CSS pur, aucune compilation), `views/assets/js/rhombus.js`,
`views/assets/images/logo.svg`, icônes dans `views/partials/icons.php` + helper `icon()`.

## Smart Reservation : roles et regles metier

| Role | Acces |
|------|-------|
| Visiteur | site public, catalogue ; la reservation demande une connexion |
| Utilisateur (`role=user`) | front-office : reserver, `my-reservations` (annuler), son profil. **Aucun acces** au back-office |
| Administrateur (`role=admin`) | back-office : `dashboard` (statistiques), `reservations` (accepter / refuser / annuler), `resources` (ajouter / modifier / supprimer), `admin` (utilisateurs) |

Les pages admin sont protegees cote serveur par `Controller::requireAdmin()` (un utilisateur simple est renvoye vers l'accueil).

Compte admin du jeu de donnees : `admin@tuniquest.tn` / `Admin@123` (a changer).

Regles de reservation :
- Disponibilite par creneau : `stock total - quantites des reservations actives qui chevauchent le creneau`.
  Statuts actifs : En attente, Confirmée. Annulée / Refusée / Expirée restituent le stock.
- Un meme utilisateur peut avoir des creneaux qui se chevauchent tant qu'il reste du stock.
- Refus : debut dans le passe, fin <= debut, duree < 30 min ou > 14 jours, reservation a plus d'un an, quantite < 1.
- `expire_at` : une demande En attente expire au debut du creneau si l'admin ne l'a pas traitee.
- Un utilisateur annule seulement ses reservations, avant leur debut.
- Formulaires POST proteges par jeton CSRF.

## Smart Check (verifications automatiques a la reservation)
1. **Validation des temps** : pas dans le passe, fin > debut, duree 30 min - 14 jours.
2. **Collision utilisateur** : meme utilisateur + ressources DIFFERENTES du MEME TYPE + creneaux qui se chevauchent => refus
   (on ne peut pas utiliser deux guides / deux vehicules a la fois). La meme ressource en plus grande quantite reste permise.
3. **Stock par creneau** : stock total - reservations actives qui chevauchent.
4. **Suggestion** : s'il n'y a pas de place, le systeme propose le prochain creneau libre de meme duree (pas de 30 min, 7 jours).
5. **Refus admin** : l'admin saisit un motif (par defaut "Pas de place disponible sur ce creneau.") affiche a l'utilisateur.

## Paiement et blocage de 5 minutes
1. L'utilisateur reserve -> statut **En attente de paiement**, la place est **bloquee 5 minutes** (`expire_at = maintenant + 5 min`).
   Pendant ce temps le stock est deja decompte : personne d'autre ne peut prendre la meme place sur ce creneau.
2. Il paie sur la page `payment` (compte a rebours). Paiement SIMULE : carte test `4242 4242 4242 4242` (acceptee),
   `4000 0000 0000 0002` (refusee). Aucune donnee de carte n'est stockee (seulement la reference `TQ-XXXXXXXX`).
3. Paiement reussi dans les 5 min -> statut **Confirmée** directement (pas de validation admin ; l'admin peut toujours modifier / annuler).
4. Pas de paiement, delai depasse, annulation ou probleme -> **Expiree / Annulee** et la place redevient disponible
   immediatement (`Reservation::activeSql()` ignore les blocages expires, sans tache planifiee).
5. Prix : champ `price` par ressource (modifiable par l'admin) ; montant = prix x quantite.

## CRUD des réservations (grille 1.1) et validation (grille 2.1)

| Opération | Front-office | Back-office (admin) |
|-----------|--------------|---------------------|
| Create    | modal « Réserver » (`book`) | — |
| Read      | `my-reservations` (jointure ressource) | `reservations` (jointures ressource + utilisateur) |
| Update    | `edit-reservation&id=` : dates / quantité (réservation en attente de paiement ou en attente, avant son début) | `reservation-edit&id=` : toute réservation active |
| Delete    | `my-reservations` : réservations terminées / annulées / refusées / expirées | `reservations` : mêmes statuts (annuler d'abord si encore active) |

La modification revérifie les règles métier (dates, stock du nouveau créneau en excluant la réservation elle-même, collision, montant recalculé).

Validation : PHP côté serveur (contrôleurs + `helpers.php`) **et** JS côté client dans `views/assets/js/validation.js`
(`<form data-validate>` + `data-rules="required|email|minlen:6..."` sur les champs ; novalidate activé, donc pas de HTML5 seul).

## Paiements (admin)
Page `payments` (menu Administration > Paiements) et cartes du tableau de bord : total encaissé, encaissé ce mois-ci, nombre de paiements, panier moyen, historique détaillé (jointures réservations + ressources + utilisateurs). Seules les réservations payées et « Confirmée » comptent dans le total.

## Sécurité du paiement
- Mode `simulation` (par défaut) : cartes de test, contrôle de Luhn, réservation annulée après 5 refus.
- Mode `konnect` : voir `config/payment.php`. Le client paie sur la page de Konnect ; le serveur vérifie le statut, la commande, la devise et le montant via l'API.
- Une réservation payée ne peut ni être supprimée ni augmenter en quantité.
- Un paiement reçu hors délai est marqué « à rembourser » (remboursement manuel).
- Le rôle admin n'est plus attribué selon l'email. Pour promouvoir un compte : `UPDATE users SET role='admin' WHERE email='...';`
- En production : HTTPS obligatoire, utilisateur MySQL dédié avec mot de passe (pas `root`).
- 2FA et mot de passe oublié : les codes ne s'affichent plus à l'écran. En développement ils sont dans le terminal de `php -S` (ou le journal d'erreurs Apache), lignes `[MAIL]`. Voir `config/mail.php`.

## ClicToPay
Dans `config/payment.local.php` :
`<?php return ['mode' => 'clictopay', 'ctp_user' => '...', 'ctp_password' => '...', 'app_url' => 'http://localhost:8000/index.php'];`
Les identifiants de test sont fournis par Monétique Tunisie / votre banque. Pour la production, changer `ctp_url`.
Limite : si le client paie puis ne revient pas sur le site, vérifier dans le back-office ClicToPay.
