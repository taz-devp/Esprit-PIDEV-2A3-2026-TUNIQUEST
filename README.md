# Marketplace – Module Annonce ⇄ Catégorie

PHP (MVC, POO, PDO) – **Front Office : template Montana** · **Back Office : template Rhombus**.

## 1. Installation

1. Copier le dossier dans `htdocs/` (XAMPP) ou `www/` (WAMP).
2. Importer `database/marketplace.sql` dans phpMyAdmin (crée la base `marketplace_db` avec des données de test).
3. Adapter si besoin `app/config/config.php` (utilisateur / mot de passe MySQL).
4. **Compiler le thème Rhombus (obligatoire une seule fois)** – nécessite Node.js :
   ```bash
   cd rhombus-build
   npm install
   npm run build        # génère public/assets/back/admin.css et admin.js
   ```
5. Lancer le projet (PHP ≥ 8.0) :
   ```bash
   php -S localhost:8000 -t public
   ```
   - Front Office : http://localhost:8000/index.php
   - Back Office  : http://localhost:8000/admin/index.php

   (Avec XAMPP : `http://localhost/<dossier>/public/index.php` et `.../public/admin/index.php`.)

## 2. Structure MVC

```
app/
  config/        config.php (BD), icons.php (icônes Rhombus)
  core/          Database (PDO singleton), Router, Controller (base)
  models/        Annonce, Categorie  (POO : attributs privés, getters, validate(), CRUD PDO)
  controllers/
    front/       FrontAnnonceController   (liste, détail, dépôt)
    back/        BackDashboardController, BackAnnonceController, BackCategorieController
  views/
    front/       layout Montana + annonce/{index,show,form}
    back/        layout Rhombus + dashboard, annonce/{index,form}, categorie/{index,form}
database/        marketplace.sql
public/
  index.php      point d'entrée Front
  admin/index.php point d'entrée Back
  assets/front   css/js/img/fonts de Montana
  assets/back    admin.css / admin.js (compilés) + images
  assets/js/form-validation.js   validation JS des formulaires
rhombus-build/   sources Tailwind/Hummingbird de Rhombus à compiler
```

## 3. Ce qui correspond à la grille de l'enseignante

| Exigence | Où |
|---|---|
| CRUD de 2 entités liées par jointure | `Categorie` + `Annonce` ; `Annonce::search()` fait un `INNER JOIN`, `Categorie::all()` un `LEFT JOIN` + `COUNT` |
| Back Office | ajout / modification / suppression / liste + filtres (annonces et catégories) |
| Front Office | liste filtrable par catégorie et mot-clé, détail, dépôt d'une annonce |
| Validation JS | `public/assets/js/form-validation.js` (règles via `data-rules`) |
| Validation PHP | `Annonce::validate()` et `Categorie::validate()` |
| Règles métiers | catégorie non supprimable si elle contient des annonces ; annonce expirée masquée du Front ; pas de doublon (titre + catégorie + date début) ; fin ≥ début ; prix > 0 ; début non passé à la création |
| MVC / POO / PDO | voir structure ; requêtes préparées partout |
| Sécurité | échappement `e()`, jeton CSRF sur tous les POST, suppression en POST uniquement |

## 4. Git (commits suggérés)

```
feat: structure MVC + connexion PDO
feat: modèles Categorie et Annonce
feat: CRUD catégorie (back office)
feat: CRUD annonce avec jointure (back office)
feat: front office Montana (liste, détail, dépôt)
feat: validation JS et PHP des formulaires
feat: règles métiers (doublons, expiration, suppression catégorie)
```
Pense à déplacer tes tickets dans le GitHub Project Board.
