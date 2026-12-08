# complet1

Application web de gestion d'événements avec un module de **planification de voyages** (Trip et Préférences). Projet réalisé dans le cadre du module **Projet Technologies Web 2A** (ESPRIT, année universitaire 2026-2027).

## Description

**complet1** est une application web développée en **PHP** (architecture MVC) qui comprend un Front Office pour les utilisateurs et un Back Office sécurisé pour les administrateurs et les organisateurs.

**Objectif** : permettre de planifier des voyages en tenant compte des préférences de chaque utilisateur, et offrir aux gestionnaires une vue claire de l'activité.

**Problème résolu** : planifier un voyage à la main, sans tenir compte des goûts de l'utilisateur, est long et peu adapté. Le module de planification centralise les voyages et les préférences, et le tableau de bord affiche automatiquement les statistiques.

**Fonctionnalités principales** :

- **Module Planification** :
  - Gestion des **voyages** (`Trip`) : création, consultation, modification, suppression
  - Gestion des **préférences** (`Preference`) de l'utilisateur pour personnaliser la planification
  - Statistiques des voyages affichées dans le Back Office
- Gestion des événements, réservations et liste d'attente
- **Back Office** protégé par rôle (administrateur / organisateur)
- **Tableau de bord** : remplissage, réservations confirmées, liste d'attente, revenus et statistiques de planification

## Table des Matières

- [Installation](#installation)
- [Utilisation](#utilisation)
- [Contributions](#contributions)
- [Licence](#licence)

## Installation

1. Clonez le repository :
   ```bash
   git clone https://github.com/utilisateur/complet1.git
   cd complet1
   ```

2. Si vous utilisez WAMP ou XAMPP :

* Placez le dossier `complet1` dans le dossier `www` (WAMP) ou `htdocs` (XAMPP).
* Démarrez Apache et MySQL depuis l'interface de WAMP/XAMPP.
* Accédez au projet via http://localhost/complet1.

3. Configurez la base de données :

* Créez une base de données MySQL depuis phpMyAdmin.
* Importez le fichier SQL du projet (ex : `database/complet1.sql`).
* Renseignez vos paramètres de connexion (hôte, base, utilisateur, mot de passe) dans le fichier de configuration.

> **Important** : remplacez le lien du repository par celui de votre projet.

## Utilisation

### Installation de PHP

Pour utiliser ce projet, vous devez installer PHP. Voici les étapes :

1. Téléchargez PHP à partir du site officiel : [PHP - Téléchargement](https://www.php.net/downloads.php).

2. Installez PHP en suivant les instructions spécifiques à votre système d'exploitation :

   - Pour **Windows**, vous pouvez utiliser [XAMPP](https://www.apachefriends.org/fr/index.html) ou [WampServer](http://www.wampserver.com/).
   - Pour **macOS**, vous pouvez utiliser [Homebrew](https://brew.sh/), puis exécuter la commande suivante dans le terminal :
     ```bash
     brew install php
     ```
   - Pour **Linux**, vous pouvez installer PHP via le gestionnaire de paquets. Par exemple, sur Ubuntu :
     ```bash
     sudo apt update
     sudo apt install php
     ```

3. Vérifiez l'installation de PHP :
   ```bash
   php -v
   ```

### Module Planification (Trip et Préférences)

1. Connectez-vous à l'application.
2. Renseignez vos **préférences** (Preference) pour personnaliser la planification.
3. Créez et gérez vos **voyages** (Trip) à partir du module de planification.
4. Dans le Back Office, consultez les statistiques des voyages sur le tableau de bord.

### Rôles

| Rôle | Droits |
|------|--------|
| **Administrateur** | Accède au Back Office et voit les statistiques de tous les événements |
| **Organisateur** | Accède au Back Office et voit uniquement les statistiques de ses événements |

## Contributions

Nous remercions tous ceux qui ont contribué à ce projet !

### Contributeurs

Les personnes suivantes ont contribué à ce projet :

- [Utilisateur1](https://github.com/utilisateur1) - Module Planification (Trip et Préférences)
- [Utilisateur2](https://github.com/utilisateur2) - Gestion des événements et réservations
- [Utilisateur3](https://github.com/utilisateur3) - Rédaction de la documentation

Si vous souhaitez contribuer, suivez les étapes ci-dessous pour faire un **fork**, créer une nouvelle branche et soumettre une **pull request**.

### Comment contribuer ?

1. **Fork le projet** : Allez sur la page GitHub du projet et cliquez sur le bouton **Fork** dans le coin supérieur droit.

2. **Clonez votre fork** :
   ```bash
   git clone https://github.com/votre-utilisateur/complet1.git
   cd complet1
   ```

3. **Créez une branche** :
   ```bash
   git checkout -b ma-nouvelle-fonctionnalite
   ```

4. **Validez et poussez vos modifications** :
   ```bash
   git add .
   git commit -m "Ajout de ma nouvelle fonctionnalité"
   git push origin ma-nouvelle-fonctionnalite
   ```

5. **Ouvrez une Pull Request** vers la branche `main`.

## Licence

Ce projet est sous la licence **MIT**. Pour plus de détails, consultez le fichier [LICENSE](./LICENSE).

### Détails sur la licence MIT

La licence MIT est une licence de logiciel libre permissive : elle permet d'utiliser, copier, modifier et redistribuer le code, à condition de conserver la mention de copyright et de licence.
