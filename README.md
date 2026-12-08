# Nom du Projet

Application web de gestion d'événements et de voyages, avec réservations, liste d'attente et suivi des revenus. Projet réalisé dans le cadre du module **Projet Technologies Web 2A** (ESPRIT, année universitaire 2026-2027).

## Description

**Nom du Projet** est une application web développée en **PHP** (architecture MVC) qui permet de gérer des événements, leurs réservations et les voyages associés, via une interface publique et un Back Office sécurisé.

**Objectif** : centraliser la gestion des événements et offrir aux organisateurs une vue claire de leur activité.

**Problème résolu** : suivre manuellement le remplissage des événements, la liste d'attente et les revenus est long et source d'erreurs. L'application automatise ces calculs et les affiche dans un tableau de bord.

**Fonctionnalités principales** :

- Gestion des événements (création, modification, suppression)
- Réservations avec gestion des places et **liste d'attente**
- Gestion des voyages (planner)
- **Back Office** protégé par rôle (administrateur / organisateur)
- **Tableau de bord** : taux de remplissage, réservations confirmées, liste d'attente, revenus
- Filtrage par rôle : l'administrateur voit tous les événements, l'organisateur voit uniquement les siens

## Table des Matières

- [Installation](#installation)
- [Utilisation](#utilisation)
- [Contributions](#contributions)
- [Licence](#licence)

## Installation

1. Clonez le repository :
   ```bash
   git clone https://github.com/utilisateur/projet.git
   cd projet
   ```

2. Si vous utilisez WAMP ou XAMPP :

* Placez le projet dans le dossier `www` (WAMP) ou `htdocs` (XAMPP).
* Démarrez Apache et MySQL depuis l'interface de WAMP/XAMPP.
* Accédez au projet via http://localhost/projet.

3. Configurez la base de données :

* Créez une base de données MySQL (ex : `nom_projet`) depuis phpMyAdmin.
* Importez le fichier SQL du projet (ex : `database/schema.sql`).
* Renseignez vos paramètres de connexion (hôte, nom de la base, utilisateur, mot de passe) dans le fichier de configuration du projet.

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

3. Vérifiez l'installation de PHP en exécutant la commande suivante dans votre terminal :
   ```bash
   php -v
   ```

### Accès à l'application

- **Front Office** : http://localhost/projet
- **Back Office** : http://localhost/projet/admin (accès réservé aux administrateurs et organisateurs)

| Rôle | Droits |
|------|--------|
| **Administrateur** | Voit les statistiques de tous les événements |
| **Organisateur** | Voit uniquement les statistiques de ses propres événements |

## Contributions

Nous remercions tous ceux qui ont contribué à ce projet !

### Contributeurs

Les personnes suivantes ont contribué à ce projet :

- [Utilisateur1](https://github.com/utilisateur1) - Back Office et tableau de bord
- [Utilisateur2](https://github.com/utilisateur2) - Gestion des événements et réservations
- [Utilisateur3](https://github.com/utilisateur3) - Rédaction de la documentation

Si vous souhaitez contribuer, suivez les étapes ci-dessous pour faire un **fork**, créer une nouvelle branche et soumettre une **pull request**.

### Comment contribuer ?

1. **Fork le projet** : Allez sur la page GitHub du projet et cliquez sur le bouton **Fork** dans le coin supérieur droit pour créer une copie du projet dans votre propre compte GitHub.

2. **Clonez votre fork** : Clonez le fork sur votre machine locale :
   ```bash
   git clone https://github.com/votre-utilisateur/projet.git
   cd projet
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

5. **Ouvrez une Pull Request** depuis votre branche vers la branche `main` du projet.

## Licence

Ce projet est sous la licence **MIT**. Pour plus de détails, consultez le fichier [LICENSE](./LICENSE).

### Détails sur la licence MIT

La licence MIT est une licence de logiciel libre permissive : elle permet d'utiliser, copier, modifier et redistribuer le code, à condition de conserver la mention de copyright et de licence.
