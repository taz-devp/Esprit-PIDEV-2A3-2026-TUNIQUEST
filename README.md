# Événements & Festivals — PHP MVC + PDO (Front Montana + Back Rhombus)

Application d'événements avec **Front Office** (template *Montana*) et **Back Office** (template *Rhombus*),
assemblés selon la méthode de l'atelier « Intégration Template » : head / navbar / footer / scripts écrits **une seule fois**.

## Installation sous XAMPP (pas à pas)

1. Installer **XAMPP** (PHP 8.0 ou plus), lancer le *XAMPP Control Panel* puis **Start** sur **Apache** et **MySQL**.
2. Copier le dossier `events_app` dans `C:\xampp\htdocs\` → `C:\xampp\htdocs\events_app`.
3. Ouvrir http://localhost/phpmyadmin → onglet **Importer** → choisir `events_app/database.sql` → **Importer**
   (crée la base `events_db`, les tables et les données de test).
4. `config/Database.php` est déjà réglé pour XAMPP (utilisateur `root`, mot de passe vide).
5. **Compiler le Back Office (une seule fois)** – Rhombus est un template Vite/Tailwind :
   - installer **Node.js LTS** (version 20.19+ ou 22.12+) : https://nodejs.org
   - ouvrir un terminal dans `events_app/rhombus` puis :
     ```
     npm install
     npm run build
     ```
   - le résultat est écrit tout seul dans `public/back/` (vérifier que `public/back/signin.html` existe).
   - Si vous modifiez les classes CSS des vues du back office, relancez `npm run build`.
   - Sans cette étape le back office fonctionne mais avec une feuille de secours (`public/css/back-fallback.css`).
6. Ouvrir http://localhost/events_app/

## Comptes de test (mot de passe : `password`)
| Rôle | Email | Accès |
|---|---|---|
| Administrateur | admin@test.com | Front + Back |
| Organisateur | orga@test.com | Front + Back (ses événements) |
| Participant | user@test.com | Front seulement |

## Structure (principe de l'atelier)
```
events_app/
├─ index.php                    contrôleur frontal (routes ?c=...&a=...)
├─ core/helpers.php             render() : choisit le layout front ou back
├─ controllers/  models/  config/
├─ views/
│  ├─ layouts/front.php         assemble les partials Montana  (équivalent de layout.php de l'atelier)
│  ├─ layouts/back.php          assemble les partials Rhombus
│  ├─ partials/front/           head, navbar (lien actif), footer, scripts
│  ├─ partials/back/            head, sidebar (lien actif), topbar, footer, scripts
│  ├─ front/  auth/             pages du Front Office (HTML pur, sans require)
│  └─ back/                     pages du Back Office   (HTML pur, sans require)
├─ public/
│  ├─ front/  (css, js, img, fonts de Montana)
│  ├─ back/   (généré par « npm run build » depuis rhombus/)
│  ├─ css/events.css            styles propres à l'application
│  └─ js/validation.js
└─ rhombus/                     sources du template Rhombus (Vite + Tailwind)
```
Le lien actif du menu vient de `$currentPage` (défini dans `pageMeta()` de `core/helpers.php`).

## Emails de confirmation
- Par défaut, les emails sont enregistrés dans `storage/mails/` (ouvrir les .html dans le navigateur).
- Pour les envoyer vraiment : `config/mail.php` > `'enabled' => true` + identifiants SMTP (Gmail : mot de passe d'application).
- `config/mail.php` est ignoré par Git : ne publiez jamais vos identifiants.
