# MyApp - Sessions & Sécurité PHP (+ Membre 3 : Authentification à 2 facteurs)

Projet web touristique (événements, festivals, localisation, taxis, guides).
Architecture MVC du workshop : `config/`, `models/`, `controllers/`, `views/`, `index.php`.

## Installation (XAMPP / WAMP)

1. Copiez le dossier `MYAPP` dans `htdocs` (XAMPP) ou `www` (WAMP).
2. Démarrez Apache + MySQL.
3. Dans phpMyAdmin → onglet SQL : importez/exécutez `database.sql`
   (crée la base `session` et la table `users`, 2FA incluse).
   - Si la table `users` existe déjà : exécutez uniquement le `ALTER TABLE` en commentaire dans `database.sql`.
4. Vérifiez `config/database.php` (nom de base, utilisateur, mot de passe).
5. Ouvrez http://localhost/MYAPP/index.php

## Créer un administrateur

Inscrivez-vous, puis dans phpMyAdmin (table `users`) mettez `role = admin` pour ce compte.

## Partie Membre 3 : 2FA (TOTP)

Fichiers concernés :
- `models/UserModel.php` : attributs `twoFactorSecret`, `twoFactorEnabled` + getters/setters
- `controllers/AuthController.php` : section « TWO-FACTOR AUTHENTICATION (TOTP) - MEMBER 3 » + bloc 2FA dans `login()`
- `index.php` : cas `verify_2fa` et `security_2fa` + redirection dans le cas `login`
- `views/verify_2fa.php`, `views/security_2fa.php`

Tester :
1. Connectez-vous → `index.php?action=security_2fa` → entrez la clé dans Google/Microsoft Authenticator (saisie manuelle) → confirmez avec le code.
2. Déconnexion puis reconnexion : le code à 6 chiffres est demandé avant d'accéder à l'espace.
3. Mauvais code → erreur ; 5 échecs ou 5 minutes → retour à la connexion.
4. Désactivation : mot de passe requis.

Les parties Inscription / Login / Logout / Rôles viennent du workshop (code de référence), pour que le projet soit exécutable seul.
Au moment de fusionner avec les autres membres, reprenez uniquement les éléments marqués « MEMBER 3 » et le bloc 2FA de `login()`.
