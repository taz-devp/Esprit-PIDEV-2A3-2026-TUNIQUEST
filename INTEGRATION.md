# Module 4 – Review + Review_Report (Mohamed Zoubair Haddad)

Guide d'intégration. Architecture MVC, POO, PDO préparé, validation PHP + JS, CSRF, rôles (workshop).

## 1. Fichiers du module (aucun fichier existant n'est remplacé, sauf `index.php` et les 2 layouts à compléter)

| Fichier | Rôle |
|---|---|
| `sql/reviews.sql` | Tables `reviews` et `review_reports` (FK interne avec `ON DELETE CASCADE`) |
| `models/ReviewModel.php` | Entité Review (POO : attributs privés, getters/setters, `fromArray`) |
| `models/ReviewReportModel.php` | Entité Review_Report |
| `controllers/ReviewController.php` | CRUD Review, jointures, règles R1, R2, R5, R7, R9 |
| `controllers/ReviewReportController.php` | CRUD Review_Report (FO : créer / lire / modifier / supprimer SES signalements ; BO : tout lire, changer le statut, supprimer), règles R3, R4, R6, R8, R10 |
| `views/reviews.php` | FO : reviews d'une expérience + création |
| `views/review_edit.php` | FO : modification de sa review |
| `views/review_write.php` | FO : **Write a review** (étoiles 1 à 5, texte, photo facultative) |
| `views/partials/review_actions.php` | Barre « **All reviews (N)** » + bouton « **Write a review** » : à inclure aussi dans la page de détail d'une expérience (Marketplace) |
| `views/partials/star_picker.php` | Étoiles cliquables (CSS pur, sans JS) |
| `views/partials/photo_field.php` | Champ « Add a photo » (+ aperçu et case « Remove » à l'édition) |
| `uploads/reviews/` | Photos envoyées (contient un `.htaccess` qui interdit toute exécution de code) |
| `sql/reviews_add_photo.sql` | Migration : ajoute la colonne `photo` si la table `reviews` existe déjà |
| `sql/reviews_advanced.sql` | Migration (à exécuter **une fois**) : colonnes `flagged`, `flag_reason` (modération automatique) et `category` (signalements) |
| `config/content_filter.php` | Liste des mots interdits (`ContentFilter::BANNED_WORDS`), à copier avec le module |
| `views/admin_stats.php`, `views/partials/pagination.php` | Page Statistics du Back Office et pagination commune |
| `views/review_report.php` | FO : signaler une review |
| `views/my_reports.php` | FO : mes signalements (liste JOIN, modifier / supprimer tant qu'ils sont `pending`) |
| `views/report_edit.php` | FO : modifier le motif de mon signalement |
| `views/my_reviews.php` | FO : mes reviews (modifier / supprimer) |
| `views/admin_reviews.php` | BO : toutes les reviews (stats, suppression) |
| `views/admin_reports.php` | BO : signalements (filtre, accepter / rejeter / rouvrir, supprimer) |
| `assets/js/review.js` | Validation JavaScript + confirmation de suppression (fichier externe : CSP) |

## 2. Base de données

1. Les tables `users` (workshop) et `experiences` (module Marketplace) doivent déjà exister.
2. Exécuter `sql/reviews.sql` dans phpMyAdmin.

**Noms de la table des expériences :** le module suppose `experiences(id_experience, localisation, ...)`.
Si le membre Marketplace utilise d'autres noms, modifier **uniquement** ces 3 constantes en haut de `ReviewController.php` :

```php
public const EXPERIENCE_TABLE = 'experiences';
public const EXPERIENCE_PK    = 'id_experience';
public const EXPERIENCE_LABEL = 'localisation';   // colonne affichée comme nom de l'expérience
```

## 3. Modifier `index.php`

### 3.1 Après `$authController = new AuthController();`

```php
// >>> MODULE REVIEW (Membre 4) : controllers
require_once __DIR__ . '/controllers/ReviewController.php';
require_once __DIR__ . '/controllers/ReviewReportController.php';
$reviewController = new ReviewController();
$reportController = new ReviewReportController();
// <<< MODULE REVIEW : controllers
```

### 3.2 Dans le `switch`, avant le cas `home` / `default` : routes Front Office

```php
    // >>> MODULE REVIEW (Membre 4) : routes Front Office
    // ---------------- REVIEWS D'UNE EXPÉRIENCE + CREATE ----------------
    // ---------------- ALL REVIEWS d'une expérience (READ) ----------------
    case 'reviews':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $experienceId = (int) ($_GET['experience_id'] ?? 0);
        $experienceLabel = $reviewController->getExperienceLabel($experienceId);
        if ($experienceLabel === null) {
            http_response_code(404);
            echo '404 - Experience not found';
            break;
        }
        $reviews    = $reviewController->findVisibleByExperience($experienceId);
        $summary    = $reviewController->getRatingSummary($experienceId);
        $myReview   = $reviewController->findByUserAndExperience($userId, $experienceId);
        $csrfToken  = $reviewController->getCsrfToken();
        require __DIR__ . '/views/reviews.php';
        break;

    // ---------------- WRITE A REVIEW (CREATE : étoiles + texte + photo) ----------------
    case 'review_write':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $experienceId = (int) ($_GET['experience_id'] ?? 0);
        $experienceLabel = $reviewController->getExperienceLabel($experienceId);
        if ($experienceLabel === null) {
            http_response_code(404);
            echo '404 - Experience not found';
            break;
        }
        $myReview = $reviewController->findByUserAndExperience($userId, $experienceId);   // R1
        $errors = [];
        $old = [];
        if ($myReview === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->createReview($userId, $experienceId, $_POST, $_FILES);
            if (empty($errors)) {
                $_SESSION['flash'] = 'Your review has been published.';
                header('Location: index.php?action=reviews&experience_id=' . $experienceId);
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/review_write.php';
        break;

    // ---------------- MY REVIEWS (READ) ----------------
    case 'my_reviews':
        AuthController::requireAuth();
        $userId     = (int) $_SESSION['user_id'];
        $errors     = [];
        $myReviews  = $reviewController->findAllByUser($userId);
        $csrfToken  = $reviewController->getCsrfToken();
        require __DIR__ . '/views/my_reviews.php';
        break;

    // ---------------- UPDATE (auteur uniquement) ----------------
    case 'review_edit':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $review = $reviewController->findById((int) ($_GET['review_id'] ?? 0));
        if ($review === null || $review->getUserId() !== $userId) {
            http_response_code(403);
            die('Access denied: this review is not yours.');
        }

        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->updateReview($userId, $review->getReviewId(), $_POST, $_FILES);
            if (empty($errors)) {
                $_SESSION['flash'] = 'Your review has been updated.';
                header('Location: index.php?action=reviews&experience_id=' . $review->getExperienceId());
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/review_edit.php';
        break;

    // ---------------- DELETE (auteur uniquement, POST + CSRF) ----------------
    case 'review_delete':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=my_reviews');
            exit;
        }
        $userId = (int) $_SESSION['user_id'];
        $errors = $reviewController->deleteReview($userId, (int) ($_POST['review_id'] ?? 0), $_POST);
        $_SESSION['flash'] = empty($errors) ? 'Your review has been deleted.' : implode(' ', $errors);

        // Redirection : liste blanche (jamais une URL venant du formulaire)
        $back = (string) ($_POST['back'] ?? '');
        if (preg_match('/^reviews&experience_id=\d+$/', $back)) {
            header('Location: index.php?action=' . $back);
        } else {
            header('Location: index.php?action=my_reviews');
        }
        exit;

    // ---------------- CREATE d'un signalement (Review_Report) ----------------
    case 'review_report':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $review = $reviewController->findById((int) ($_GET['review_id'] ?? 0));
        if ($review === null || $review->getStatus() !== 'visible') {
            http_response_code(404);
            echo '404 - Review not found';
            break;
        }

        $errors = [];
        $old = [];
        if ($review->getUserId() === $userId) {
            $errors[] = 'You cannot report your own review.';
        } elseif ($reportController->hasUserReported($userId, $review->getReviewId())) {
            $errors[] = 'You have already reported this review.';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->createReport($userId, $review->getReviewId(), $_POST);
            if (empty($errors)) {
                $_SESSION['flash'] = 'Thank you, your report has been sent to the administrators.';
                header('Location: index.php?action=reviews&experience_id=' . $review->getExperienceId());
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/review_report.php';
        break;
    // <<< MODULE REVIEW : routes Front Office

    // ---------------- MES SIGNALEMENTS : liste / modification / suppression ----------------
    case 'my_reports':
        AuthController::requireAuth();
        $myReports = $reportController->findByUser((int) $_SESSION['user_id']);
        $errors    = [];
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/my_reports.php';
        break;

    case 'report_edit':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $report = $reportController->findOneByUser($userId, (int) ($_GET['report_id'] ?? 0));
        if ($report === null) {
            http_response_code(404);
            echo '404 - Report not found';
            break;
        }
        if ($report->getStatus() !== 'pending') {
            $_SESSION['flash'] = 'This report has already been processed by an administrator and can no longer be changed.';
            header('Location: index.php?action=my_reports');
            exit;
        }
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->updateMyReport($userId, $report->getReportId(), $_POST);
            if (empty($errors)) {
                $_SESSION['flash'] = 'Your report has been updated.';
                header('Location: index.php?action=my_reports');
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/report_edit.php';
        break;

    case 'report_delete':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->deleteMyReport((int) $_SESSION['user_id'], (int) ($_POST['report_id'] ?? 0), $_POST);
            $_SESSION['flash'] = empty($errors) ? 'Your report has been deleted.' : implode(' ', $errors);
        }
        header('Location: index.php?action=my_reports');
        exit;
```

### 3.3 Dans le `switch`, routes Back Office (rôle admin uniquement)

```php
    // >>> MODULE REVIEW (Membre 4) : routes Back Office (rôle admin uniquement)
    // ---------------- ADMIN : liste des reviews ----------------
    case 'admin_reviews':
        AuthController::requireRole('admin');
        $user           = $authController->findById((int) $_SESSION['user_id']);
        $errors         = [];
        $allReviews     = $reviewController->findAllForAdmin();
        $totalReviews   = $reviewController->countReviews();
        $totalHidden    = $reviewController->countHiddenReviews();
        $pendingReports = $reportController->countByStatus('pending');
        $csrfToken      = $reviewController->getCsrfToken();
        require __DIR__ . '/views/admin_reviews.php';
        break;

    // ---------------- ADMIN : suppression d'une review ----------------
    case 'admin_review_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->adminDeleteReview((int) ($_POST['review_id'] ?? 0), $_POST);
            $_SESSION['flash'] = empty($errors) ? 'Review deleted.' : implode(' ', $errors);
        }
        header('Location: index.php?action=admin_reviews');
        exit;

    // ---------------- ADMIN : liste des signalements (JOIN) ----------------
    case 'admin_reports':
        AuthController::requireRole('admin');
        $user         = $authController->findById((int) $_SESSION['user_id']);
        $errors       = [];
        $statusFilter = $_GET['status'] ?? null;
        if (!in_array($statusFilter, ReviewReportController::STATUSES, true)) {
            $statusFilter = null;
        }
        $reports   = $reportController->findAllForAdmin($statusFilter);
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/admin_reports.php';
        break;

    // ---------------- ADMIN : changement de statut d'un signalement ----------------
    case 'admin_report_status':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->updateStatus(
                (int) ($_POST['report_id'] ?? 0),
                (string) ($_POST['status'] ?? ''),
                $_POST
            );
            $_SESSION['flash'] = empty($errors) ? 'Report updated.' : implode(' ', $errors);
        }
        header('Location: index.php?action=admin_reports');
        exit;

    // ---------------- ADMIN : suppression d'un signalement ----------------
    case 'admin_report_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->deleteReport((int) ($_POST['report_id'] ?? 0), $_POST);
            $_SESSION['flash'] = empty($errors) ? 'Report deleted.' : implode(' ', $errors);
        }
        header('Location: index.php?action=admin_reports');
        exit;
    // <<< MODULE REVIEW : routes Back Office
```

### 3.4 Messages "flash" (une fois, avant le `switch`)

```php
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
```

## 4. Layouts : ajouter les liens du module

Dans `views/layout.php` (FO), dans le menu pour un utilisateur connecté :

```php
<a href="index.php?action=experiences">Experiences</a>   <!-- ou le lien du module Marketplace -->
<a href="index.php?action=my_reviews">My reviews</a>
<a href="index.php?action=my_reports">My reports</a>
```

Dans `views/layout_admin.php` (BO), dans la barre latérale :

```php
<a href="index.php?action=admin_reviews" class="<?= $activePage === 'reviews' ? 'active' : '' ?>">
    <span class="icon">&#9733;</span> Reviews
</a>
<a href="index.php?action=admin_reports" class="<?= $activePage === 'reports' ? 'active' : '' ?>">
    <span class="icon">&#9873;</span> Review reports
</a>
```

## 5. Lien avec le module Marketplace

La page d'une expérience du Marketplace doit simplement pointer vers :
`index.php?action=reviews&experience_id=<id_experience>`

## 6. Exigences du prof couvertes

| Exigence | Où |
|---|---|
| CRUD de 2 entités liées par une jointure | Review + Review_Report ; `JOIN` dans `findAllForAdmin()` (x2), `findById()`, `findVisibleByExperience()` |
| Front Office + Back Office | Routes `reviews` (All reviews), `review_write`, `my_reviews`, `review_edit`, `review_report`, `my_reports`, `report_edit`, `report_delete` / `admin_reviews`, `admin_reports` |
| Validation JS et PHP | `assets/js/review.js` + `validateReviewInput()` / `createReport()` |
| Règles métiers | R1 à R11 (section 7) |
| MVC + POO + PDO | Models (objets), Controllers (PDO préparé), Views (affichage seul) |
| Sécurité du workshop | `requireAuth()`, `requireRole('admin')`, CSRF sur tous les POST, `htmlspecialchars()`, CSP |

## 7. Règles métiers

| # | Règle | Où |
|---|---|---|
| R1 | 1 utilisateur = 1 review par expérience (clé UNIQUE + vérification) | `createReview()` |
| R2 | rating de 1 à 5, commentaire de 10 à 500 caractères | `validateReviewInput()` + JS |
| R3 | on ne signale pas sa propre review | `createReport()` |
| R4 | 1 signalement par utilisateur et par review (clé UNIQUE + vérification) | `createReport()` |
| R5 | 3 signalements non rejetés ou plus : la review est marquée "To check" au Back Office | `findAllForAdmin()` + vue |
| R6 | signalement accepté : la review est masquée ; elle redevient visible s'il n'y a plus de signalement accepté | `syncReviewVisibility()` |
| R7 | seul l'auteur modifie / supprime sa review ; une review masquée n'est plus modifiable | `updateReview()` / `deleteReview()` |
| R8 | motif de signalement de 10 à 255 caractères | `createReport()` / `updateMyReport()` + JS |
| R9 | on ne note qu'une expérience qui existe | `createReview()` |
| R11 | photo facultative : JPG / PNG / WebP, 2 Mo max, type réel contrôlé, nom aléatoire, fichier supprimé avec la review | `validatePhotoUpload()` / `storePhoto()` + JS |
| R10 | on ne modifie / supprime que SES signalements, et seulement tant qu'ils sont `pending` (figés dès que l'admin les traite) | `updateMyReport()` / `deleteMyReport()` |

## 8. Git (traçabilité demandée par la prof)

```bash
git checkout -b feature/membre4-review
git add sql/reviews.sql
git commit -m "feat(review): add reviews and review_reports tables"
git add models/ReviewModel.php models/ReviewReportModel.php
git commit -m "feat(review): add Review and ReviewReport models"
git add controllers/ReviewController.php
git commit -m "feat(review): add ReviewController (CRUD, joins, business rules)"
git add controllers/ReviewReportController.php
git commit -m "feat(review): add ReviewReportController (create, moderate, delete)"
git add views/review_write.php views/partials uploads/reviews/.htaccess uploads/reviews/.gitignore sql/reviews_add_photo.sql views/reviews.php views/review_edit.php views/review_report.php views/my_reviews.php views/my_reports.php views/report_edit.php assets/js/review.js
git commit -m "feat(review): add front office views and JS validation"
git add views/admin_reviews.php views/admin_reports.php
git commit -m "feat(review): add back office views"
git add index.php views/layout.php views/layout_admin.php
git commit -m "feat(review): add review routes and menu links"
git push origin feature/membre4-review
```

Puis Pull Request vers `main` et déplacer la carte du Project Board ("Module Review") vers *Done*.
Envoyer les fichiers par GitHub (ou Drive) : Gmail bloque les `.zip` qui contiennent un fichier `.js`.

## 9. Section à copier dans le `README.md`

```markdown
### Module Review (Review + Review_Report)

Tourists can rate an experience (1-5 stars + comment), edit or delete their own review and
report another user's review. Administrators moderate reports in the back office.

- Front Office: `index.php?action=reviews&experience_id=<id>`, `my_reviews`, `review_edit`, `review_report`, `my_reports`, `report_edit`
- Back Office (admin only): `index.php?action=admin_reviews`, `admin_reports`
- Tables: `reviews`, `review_reports` (run `sql/reviews.sql`)
- Business rules: one review per user and experience; rating 1-5; no self-report; one report per user and review;
  accepted report hides the review; 3 open reports flag a review "To check"
- Security: PDO prepared statements, CSRF tokens, role check on every admin route, escaped output,
  server-side (PHP) + client-side (JS) validation
```


## 5. Templates : Montana (Front Office) et Rhombus (Back Office)

Les deux layouts de l'équipe sont remplacés par des templates. **Les vues du module Review n'ont pas été modifiées** :
elles utilisent toujours les mêmes classes (`.container`, `.alert`, `.badge`, `.card`, `.stats-grid`...) et les mêmes variables CSS ;
deux petites feuilles de style « pont » les adaptent au nouveau look.

| Fichier / dossier | Rôle |
|---|---|
| `views/layout.php` | Layout **Front Office** = template **Montana** (en-tête, bandeau de titre, pied de page) |
| `views/layout_admin.php` | Layout **Back Office** = template **Rhombus** (sidebar, topbar, menu utilisateur) |
| `assets/montana/` | CSS, JS, polices et images de Montana (uniquement ce qui est utilisé) + `css/fo-compat.css`, `js/fo.js` |
| `assets/rhombus/` | `admin.css` + `admin.js` (Rhombus compilé), polices Inter, `bo-compat.css`, logo |
| `tools/rhombus-build/` | Sources pour recompiler `admin.css` / `admin.js` (facultatif, voir plus bas) |

### Intégration avec les layouts de l'équipe
- Copier `views/layout.php`, `views/layout_admin.php` et tout le dossier `assets/` (les chemins sont relatifs à `index.php`).
- Ajouter les pages des autres modules dans le tableau `$navItems` en haut de chaque layout (le bloc Review est entouré de commentaires `>>> Module Review`).
- Variables attendues (inchangées) : `$title`, `$content`, et pour le BO `$activePage` + `$user`. Option FO : `$pageHeading` pour changer le titre du bandeau.
- Si d'autres membres utilisent aussi ces layouts, ils n'ont rien à changer : seuls les liens du menu sont à compléter.

### CSP (inchangée : `default-src 'self'; style-src 'self' 'unsafe-inline'`)
- Aucune ressource externe : les polices Raleway (Montana) et Inter (Rhombus) sont **hébergées en local** (le `@import` Google Fonts de Montana a été retiré).
- Aucun script inline : `fo.js` remplace le `main.js` de Montana ; le copyright utilise `date('Y')` en PHP au lieu de `document.write`.
- jQuery **3.7.1** est utilisé à la place de la 1.12 livrée avec Montana (la 1.12 déclenche une erreur CSP dans la console à chaque page).

### À personnaliser
- Le logo `assets/montana/img/logo.png` est celui du template (« Montana Resort ») : le remplacer par celui du projet.
- Textes du pied de page (`views/layout.php`) : adresse e-mail et description à adapter.
- **Licences** : Montana = CC BY 3.0 (le lien « Colorlib » du pied de page doit rester) ; Rhombus = MIT (`tools/rhombus-build/LICENSE-rhombus.txt`).

### Recompiler Rhombus (facultatif)
`admin.css` est généré par Tailwind en scannant les classes utilisées dans `views/`. Si vous ajoutez de nouvelles classes Tailwind/Hummingbird
dans une vue, recompiler (Node.js 20.19+ requis) :

```bash
cd tools/rhombus-build
npm install
npm run build      # régénère assets/rhombus/admin.css et admin.js
```


## 6. Photos des reviews (règle R11)

- **Base de données** : la table `reviews` a une colonne `photo VARCHAR(255) NULL`. `sql/reviews.sql` la crée ;
  si la table existe déjà, exécuter **une fois** `sql/reviews_add_photo.sql`.
- **Dossier** : copier `uploads/reviews/` (avec son `.htaccess`) à côté de `index.php`. Les chemins sont relatifs à `index.php`.
  Sous Linux, le dossier doit être inscriptible par le serveur web.
- **Sécurité de l'upload** (`ReviewController`) : JPG / PNG / WebP uniquement, 2 Mo maximum ;
  le vrai type est lu dans le contenu du fichier (`getimagesize`), pas dans le nom ni dans le type MIME envoyé par le navigateur ;
  le fichier est renommé avec un nom aléatoire (32 caractères hexadécimaux + extension fixe) ;
  le `.htaccess` du dossier interdit l'exécution de scripts ; la suppression d'une review (auteur ou admin) supprime aussi son fichier ;
  la CSP n'est pas modifiée (les images viennent du même site).
- **Limites PHP** : par défaut `upload_max_filesize` = 2M (php.ini) : c'est suffisant pour la limite de 2 Mo du module.
- **Git** : `uploads/reviews/.gitignore` évite de versionner les photos des utilisateurs.
- **Intégration avec le Marketplace** : dans la page de détail d'une expérience, inclure le partial
  `views/partials/review_actions.php` (variables `$experienceId` et `$reviewCount`) pour afficher « All reviews (N) » + « Write a review ».
