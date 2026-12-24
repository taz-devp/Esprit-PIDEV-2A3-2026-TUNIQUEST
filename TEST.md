# Tester le module Review (Membre 4) avant l'intégration

Ce dossier est un **mini-projet de test** sur le squelette du workshop (MVC, `index.php?action=...`,
session sécurisée, CSP, layouts des Annexes A et B).

- **Ton module (à garder pour l'intégration)** : voir la liste dans `INTEGRATION.md` (section 1).
- **Pièces de remplacement (test uniquement, à NE PAS copier)** : `controllers/AuthController.php`,
  `controllers/ExperienceController.php`, `models/UserModel.php`, `views/login.php`, `views/user_space.php`,
  `views/experiences.php`, `config/database.php`, `sql/test_data.sql`.
  Les layouts `views/layout.php` (Front Office = template **Montana**) et `views/layout_admin.php` (Back Office = template **Rhombus**) et le dossier `assets/montana/` + `assets/rhombus/` sont les nouveaux templates : voir la section 5 de `INTEGRATION.md`.

## 1. Installation (XAMPP)

1. Dossier du projet dans **`C:\xampp\htdocs\myapp\`** (pas dans `Rtdocs`, `index.php` directement dans `myapp`).
   Si `myapp` contient déjà l'ancien test : tu peux remplacer les fichiers.
2. Démarrer **Apache** et **MySQL**.
3. phpMyAdmin → base **member7** → onglet **SQL** → coller et exécuter, dans cet ordre :
   1. le contenu de `sql/test_data.sql` (users + admin + 3 expériences)
   2. le contenu de `sql/reviews.sql` (tes 2 tables)
   3. le contenu de `sql/reviews_add_photo.sql` (colonne photo) **si la table existait déjà**
   4. le contenu de `sql/reviews_advanced.sql` (colonnes `flagged`, `flag_reason`, `category`) : **une seule fois**
      (si phpMyAdmin dit « Duplicate column name », c'est déjà fait)

## 2. Comptes de test

| Rôle | Email | Mot de passe |
|---|---|---|
| user | prestataire1@test.tn | User@1234 |
| user | prestataire2@test.tn | User@1234 |
| user | touriste3@test.tn | User@1234 |
| **admin** | admin@test.tn | Admin@1234 |

Pour tester avec plusieurs comptes en même temps : un navigateur normal + une fenêtre de navigation privée.

URL de départ : `http://localhost/myapp/index.php?action=login`

## 3. Scénarios

### Front Office (compte user)

| # | Test | Résultat attendu |
|---|---|---|
| 1 | Sans connexion, ouvrir `index.php?action=reviews&experience_id=1` | Redirection vers login |
| 2 | Connexion `prestataire1`, menu **Experiences** | Chaque expérience a « **All reviews (N)** » et le bouton « **Write a review** » ; *All reviews* ouvre la page des reviews (vide au début) |
| 3 | *Write a review* → formulaire vide / commentaire `abc` / aucune étoile choisie → Publish | Erreurs rouges du **JavaScript** (sans rechargement) |
| 4 | F12 → désactiver JS (Ctrl+Shift+P → *Disable JavaScript*), F5, renvoyer des données invalides | Mêmes erreurs mais venant de **PHP** (preuve : requête POST visible dans Réseau) |
| 5 | Cliquer la 5e étoile + commentaire valide → Publish | Retour sur *All reviews* : message vert, review affichée avec le badge « Your review », moyenne mise à jour |
| 6 | Dans phpMyAdmin, table `reviews` | 1 ligne, `status` = visible |
| 7 | **R1** : le bouton devient « Edit my review » ; ouvrir `index.php?action=review_write&experience_id=1` | Pas de formulaire : « You already reviewed this experience » ; en forçant le POST : « already reviewed » |
| 8 | **Update** : *Edit* → changer le texte → Save | Modification visible, toujours 1 seule ligne en base |
| 9 | **Delete** : menu *My reviews* → Delete → confirmer | Review supprimée |
| 10 | Dans le commentaire : `<script>alert(1)</script>` | Texte affiché tel quel, **aucun popup** |
| 11 | Dans le commentaire : `' OR '1'='1` | Enregistré comme texte simple |
| 12 | F12 → supprimer l'input caché `csrf_token` → Publish | « Invalid security token » |

### Signalements (Review_Report)

| # | Test | Résultat attendu |
|---|---|---|
| 13 | `prestataire2` publie une review, puis `prestataire1` clique **Report** | Formulaire de signalement |
| 14 | Motif `abc` → Send | Erreur (10 caractères minimum), JS puis PHP |
| 15 | Motif valide → Send | Message de remerciement |
| 16 | **R4** : re-signaler la même review | « already reported » |
| 17 | **R3** : `prestataire2` ouvre l'URL `review_report&review_id=<sa review>` | « You cannot report your own review » (et pas de lien Report sur ses reviews) |
| 18 | `touriste3` signale aussi la même review | 2 signalements |

### Étoiles et photo (Write a review)

| # | Test | Résultat attendu |
|---|---|---|
| 39 | *Write a review* : cliquer sur la 4e étoile | Les 4 premières étoiles deviennent jaunes ; la note envoyée est 4 |
| 40 | Choisir une image JPG / PNG / WebP de moins de 2 Mo (champ **Add a photo**) → Publish | Review publiée ; la photo apparaît dans *All reviews*, *My reviews* (miniature) et *Back Office → Reviews* |
| 41 | Photo de plus de 2 Mo | Erreur « too large » (JS ; avec JS désactivé : PHP) |
| 42 | Renommer un fichier `.php` ou `.txt` en `.png` et l'envoyer | Erreur « must be a JPG, PNG or WebP image » (le **contenu** est contrôlé, pas le nom) |
| 43 | Photo facultative : publier sans photo | Review publiée sans image |
| 44 | phpMyAdmin : colonne `photo` ; dossier `uploads/reviews/` | Nom du type `3f9a…c1.png` (nom aléatoire), le fichier existe |
| 45 | *Edit* : étoiles pré-sélectionnées, photo actuelle affichée ; choisir une nouvelle photo → Save | Photo remplacée, **l'ancien fichier est supprimé** du dossier |
| 46 | *Edit* : cocher **Remove this photo** → Save | Photo retirée (`photo` = NULL) et fichier supprimé |
| 47 | Supprimer la review (auteur ou admin) | La review ET son fichier photo disparaissent |
| 48 | Ouvrir `http://localhost/myapp/uploads/reviews/` | Pas de liste de fichiers (Apache : `Options -Indexes`) |

### Mes signalements (Front Office : Read / Update / Delete de MON report)

Préparation : `prestataire2` publie une review, `prestataire1` la signale (scénarios 13 à 15).

| # | Test | Résultat attendu |
|---|---|---|
| 29 | `prestataire1` : menu **My reports** | Tableau (JOIN) : review signalée + auteur, mon motif, statut **Pending**, liens *Edit* / *Delete* |
| 30 | *Edit* → le motif est pré-rempli → le changer → Save | Message vert « Your report has been updated », nouveau motif dans la liste et en base |
| 31 | *Edit* → motif `abc` → Save | Erreur « 10 to 255 characters » (JavaScript, puis PHP si JS désactivé) |
| 32 | *Delete* → confirmer | Signalement supprimé (ligne retirée de `review_reports`) |
| 33 | F12 → supprimer l'input caché `csrf_token` → Delete | « Invalid security token », rien n'est supprimé |
| 34 | **R10 (propriétaire)** : `touriste3` ouvre `index.php?action=report_edit&report_id=<id du report de prestataire1>` | **404** ; *My reports* de touriste3 ne montre que ses propres signalements |
| 35 | Admin : **Accept** le signalement de `prestataire1` | Statut Accepted, review masquée |
| 36 | **R10 (figé)** : `prestataire1` → *My reports* | Badge **Accepted**, plus de liens *Edit* / *Delete* (« Closed ») |
| 37 | `prestataire1` ouvre l'URL `report_edit&report_id=<id>` du report traité | Redirection vers *My reports* + message « already been processed… » |
| 38 | Back Office : le report modifié par le touriste | Le motif affiché dans *Review reports* est le nouveau ; si le touriste a supprimé son report, il a disparu de la liste admin |

### Back Office (compte admin)

| # | Test | Résultat attendu |
|---|---|---|
| 19 | Connexion `admin@test.tn` | Redirection vers le Back Office (barre latérale sombre, étiquette BACKOFFICE) |
| 20 | **Rôles** : connecté en `user`, ouvrir `index.php?action=admin_reviews` | **403** Access denied |
| 21 | Page **Review reports** | Tableau (JOIN) : review, auteur, signalant, motif, statut |
| 22 | Cliquer **Accept** | Statut Accepted, « Review hidden » |
| 23 | **R6** : en tant que `prestataire1`, recharger les reviews de l'expérience | La review masquée a disparu |
| 24 | **R7** : en tant qu'auteur, *My reviews* | « Hidden by moderator », pas de lien Edit |
| 25 | Admin : **Reject** (ou Delete) le signalement accepté | La review redevient visible |
| 26 | Filtres All / Pending / Accepted / Rejected | Liste filtrée |
| 27 | **R5** : 3 signalements non rejetés sur une review (le compte admin peut en faire un) | Page *Reviews* : badge **To check** |
| 28 | Admin : supprimer une review depuis *Reviews* | La review et ses signalements disparaissent (cascade) |

### Fonctionnalités avancées (recherche, statistiques, modération automatique)

Préparer : avec 2 ou 3 comptes, écrire une dizaine de reviews sur la même expérience (notes différentes, une avec photo).

| # | Test | Résultat attendu |
|---|---|---|
| 29 | FO : page *Reviews* d'une expérience avec plus de 5 reviews | 5 reviews par page + liens de pagination `1 2 3 Next »` |
| 30 | Cliquer une ligne des **barres de répartition** (ex. « 5 ★ ») | Seules les reviews 5 étoiles ; un 2ᵉ clic retire le filtre |
| 31 | Filtre **Rating**, **Sort by** (Best rated / Lowest rated / Oldest), case **With photo**, puis **Apply** | Liste filtrée / triée ; les filtres restent actifs en changeant de page |
| 32 | Champ **Search** : un mot du commentaire ou un nom d'auteur | Seules les reviews qui correspondent ; message « No review matches your filters » sinon |
| 33 | **Sécurité** : taper `' OR 1=1 --` ou `%` dans Search ; modifier à la main `rating=abc`, `sort=xx`, `page=-5` dans l'URL | Aucune erreur, aucun résultat anormal (liste blanche + requêtes préparées) |
| 34 | **R12** : écrire une review contenant « arnaque » (ou « scam », « merde »...) | Publiée, avec le message « a moderator will check it » |
| 35 | Admin : *Reviews* → filtre Status = **To check** | La review apparaît avec « To check » et « Auto: Banned word: arnaque » |
| 36 | Auteur : modifier la review avec un texte propre | Le drapeau disparaît (message normal) ; avec un mot interdit, il revient |
| 37 | Admin : **Mark as checked** | Le drapeau est retiré (sans CSRF valide : refusé) |
| 38 | Un mot qui contient seulement un mot interdit (« scampi ») | Pas de drapeau (mots entiers uniquement) |
| 39 | **R13** : signaler une review sans choisir de catégorie (ou en envoyant une catégorie inventée) | « Please choose a category. » |
| 40 | Signaler avec une catégorie, puis *My reports* → Edit | La catégorie est affichée et préselectionnée ; modifiable tant que le signalement est *pending* |
| 41 | Admin : *Review reports* : filtres Status / Category / Search + pagination (10 par page) | Liste filtrée ; colonne Category |
| 42 | Admin : menu **Statistics** | Cartes (total, moyenne, à vérifier, signalements), reviews par jour (14 jours), répartition des notes, signalements par catégorie, reviews les plus signalées, expériences les mieux notées |
| 43 | Connecté en `user` : ouvrir `index.php?action=admin_stats` | **403** Access denied |

## 4. Au moment de l'intégration

Voir `INTEGRATION.md` : fichiers à copier, code à ajouter à `index.php`, liens à ajouter dans les 2 layouts, commandes Git.
