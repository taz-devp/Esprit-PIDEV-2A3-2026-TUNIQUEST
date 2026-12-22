# Esprit-PIDEV-2A3-2026-TUNIQUEST

Developed at Esprit School of Engineering – Tunisia.
PIDEV – 2nd Year Engineering Program, Academic Year 2026–2027.
Tech: PHP (MVC), MySQL, JavaScript.

---

## Module 4 – Review & Review_Report (Membre 4)

### Description
Les utilisateurs notent et commentent une expérience (**Review**) et peuvent signaler
un avis inapproprié (**Review_Report**). L'administrateur modère les avis et les signalements.

### Fonctionnalités
**Front Office (user)**
- Écrire / modifier / supprimer **mon** avis (note 1–5 par étoiles, commentaire, photo optionnelle)
- Voir les avis d'une expérience avec la moyenne en étoiles et la **répartition des notes** (barres 5★ → 1★, cliquables)
- **Recherche, filtres (note, avec photo), tri (récent, ancien, mieux / moins bien noté) et pagination** des avis
- Signaler un avis avec une **catégorie** (`My reports` : voir / modifier / supprimer mes signalements)

**Back Office (admin)**
- Liste des avis (JOIN reviews + users + expériences) avec recherche, filtres (statut, note) et pagination
- Liste des signalements (JOIN reports + reviews + users) avec filtres (statut, catégorie, recherche), accepter / rejeter
- **Modération automatique** : les avis contenant un mot interdit passent en « To check » (bouton *Mark as checked*)
- **Statistiques** : avis par jour, répartition des notes, signalements par catégorie, avis les plus signalés, expériences les mieux notées

### Règles de gestion
| # | Règle |
|---|-------|
| R1 | 1 avis par utilisateur et par expérience |
| R2 | Note entre 1 et 5 |
| R3 | Commentaire de 10 à 500 caractères |
| R4 | On ne peut pas signaler son propre avis |
| R5 | 1 signalement par utilisateur et par avis |
| R6 | 3 signalements non rejetés ⇒ l'avis passe à « To check » |
| R7 | Signalement accepté ⇒ l'avis est masqué |
| R8 | Seul l'auteur modifie son avis |
| R9 | Motif du signalement de 10 à 255 caractères |
| R10 | Mon signalement n'est modifiable/supprimable que tant qu'il est « pending » |
| R11 | Photo optionnelle JPG/PNG/WebP, 2 Mo max, type réel vérifié (`getimagesize`), nom aléatoire |
| R12 | Un commentaire contenant un mot interdit (liste dans `config/content_filter.php`) est marqué « To check » automatiquement ; le contrôle est refait à chaque modification |
| R13 | Chaque signalement a une catégorie obligatoire : spam, offensive, fake, off_topic, other (liste blanche côté serveur) |

### Architecture
- **MVC / POO** : `models/` (ReviewModel, ReviewReportModel), `controllers/` (toute la logique + SQL), `views/` (affichage seulement)
- **PDO** avec requêtes préparées (`config/database.php`)
- **Sécurité (workshop)** : sessions sécurisées, rôles (`requireAuth`, `requireRole('admin')`), jeton CSRF, `htmlspecialchars`, en-têtes de sécurité + CSP (pas de script inline)
- **Validation** : JavaScript (`assets/js/review.js`) **et** PHP (côté serveur)
- **Filtres / tri / pagination** : paramètres de l'URL nettoyés par liste blanche, requêtes préparées, `LIKE` échappé, pas de script inline
- **Templates** : Montana (Front Office, Colorlib, CC BY 3.0) et Rhombus (Back Office)

### Installation (XAMPP)
1. Copier le dossier dans `C:\xampp\htdocs\`
2. phpMyAdmin → base `member7` → onglet SQL → exécuter les fichiers de `sql/` dans cet ordre :
   `test_data.sql` (utilisateurs + expériences de test), `reviews.sql`,
   `reviews_add_photo.sql` (seulement si la table existait déjà), puis `reviews_advanced.sql` (une seule fois)
3. Ouvrir `http://localhost/<dossier>/index.php?action=login`

### Comptes de test
| Rôle | Email | Mot de passe |
|------|-------|--------------|
| user | prestataire1@test.tn | `User@1234` |
| user | touriste3@test.tn | `User@1234` |
| admin | admin@test.tn | `Admin@1234` |

### Tests et intégration
- Scénarios de test : [TEST.md](TEST.md)
- Points d'intégration avec les autres modules : [INTEGRATION.md](INTEGRATION.md)

### Gestion de projet
- Branche : `module-review_report` – commits réguliers et Pull Request vers `main`
- Suivi des tâches : GitHub Project Board (carte « Module Review & Review_Report »)

### Crédits
Template Front Office : *Montana* by Colorlib (CC BY 3.0).
Template Back Office : *Rhombus* by ThemeWagon (MIT).
