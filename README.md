# TuniQuest : plateforme web de tourisme en Tunisie

Projet intégré (PIDEV) réalisé par l'équipe **YallaDev**, classe 2A3, à [Esprit School of Engineering](https://esprit.tn), année universitaire 2026-2027.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6-F7DF1E?logo=javascript&logoColor=black)
![Licence](https://img.shields.io/badge/Licence-MIT-green)

![Page d'accueil de TuniQuest](docs/images/accueil.jpg)

## Description

**Objectif.** TuniQuest aide les voyageurs à choisir, organiser et réserver leur séjour en Tunisie depuis un seul site.

**Problème résolu.** Pour préparer un voyage, il faut souvent un site pour l'hôtel, un autre pour les événements et un autre pour les idées de visite. TuniQuest réunit ces étapes avec un seul compte, et donne aux prestataires locaux un espace pour publier leurs offres.

**Fonctionnalités principales**

| Module | Ce qu'il permet |
|---|---|
| Hôtels et restaurants | Rechercher, réserver, payer (démonstration), utiliser un code promo |
| Événements | S'inscrire, rejoindre une liste d'attente, recevoir un billet avec QR code et PDF |
| Services | Consulter et réserver les offres des prestataires locaux |
| Destinations | Explorer une carte, comparer des destinations, voir les points d'intérêt |
| Itinéraires et préférences | Répondre à un quiz de 3 questions, puis suivre un programme jour par jour avec son budget |
| Défis et récompenses | Participer, envoyer une preuve, gagner des points et les échanger |
| Avis et signalements | Noter une expérience et signaler un avis inapproprié |
| Administration | Gérer les contenus et les utilisateurs, suivre les statistiques |

Le site est disponible en français et en anglais, affiche les prix en TND, EUR ou USD, et propose un assistant de discussion.

| Quiz des préférences | Événements |
|---|---|
| ![Quiz des préférences](docs/images/quiz.jpg) | ![Liste des événements](docs/images/evenements.jpg) |

![Tableau des statistiques de l'administrateur](docs/images/statistiques.jpg)

*Les données visibles sur les captures sont fictives.*

## Table des Matières

- [Description](#description)
- [Installation](#installation)
- [Utilisation](#utilisation)
- [Contributions](#contributions)
- [Licence](#licence)

## Installation

1. Clonez le repository :

   ```bash
   git clone https://github.com/taz-devp/Esprit-PIDEV-2A3-2026-TUNIQUEST.git
   cd Esprit-PIDEV-2A3-2026-TUNIQUEST
   ```

2. Si vous utilisez XAMPP ou WAMP :

   * Placez le projet dans le dossier `htdocs` (XAMPP) ou `www` (WAMP).
   * Démarrez Apache et MySQL.
   * Accédez au projet via <http://localhost/Esprit-PIDEV-2A3-2026-TUNIQUEST/>.

3. La base de démonstration `tuniquest_demo` se crée au premier lancement. Si votre compte MySQL n'est pas `root` sans mot de passe, modifiez `core/config.php`.

### Configuration facultative

Le site fonctionne sans ces fichiers, mais les services concernés restent inactifs. Ils contiennent des clés privées et sont ignorés par Git : **ne les publiez jamais**.

| Service | Fichier à créer | Modèle à suivre |
|---|---|---|
| Codes par e-mail (paiement, mot de passe oublié) | `config/mail.local.php` | commentaire de `config/mail.php` |
| Connexion avec Google et Facebook | `config/social.local.php` | commentaire de `config/social.php` |
| Assistant de discussion (Gemini) | `chatbot/config.local.php` | `chatbot/config.example.php` |

## Utilisation

### Installation de PHP

Pour utiliser ce projet, vous devez installer PHP 8.1 ou plus et MySQL (ou MariaDB).

1. Téléchargez PHP à partir du site officiel : [PHP - Téléchargement](https://www.php.net/downloads.php).

2. Installez PHP selon votre système d'exploitation :

   - Pour **Windows**, utilisez [XAMPP](https://www.apachefriends.org/fr/index.html) ou [WampServer](https://www.wampserver.com/), qui contiennent aussi Apache et MySQL.
   - Pour **macOS**, utilisez [Homebrew](https://brew.sh/) :

     ```bash
     brew install php mariadb
     ```

   - Pour **Linux** (Ubuntu) :

     ```bash
     sudo apt update
     sudo apt install php php-mysql php-curl php-mbstring mariadb-server
     ```

3. Vérifiez l'installation :

   ```bash
   php -v
   ```

### Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@tuniquest.tn` | `Admin@1234` |
| Organisateur | `orga@tuniquest.tn` | `User@1234` |
| Utilisateur | `user@tuniquest.tn` | `User@1234` |

Ces comptes servent aux tests en local. Changez-les avant toute mise en ligne.

### Pages principales

| Page | Adresse |
|---|---|
| Accueil et connexion | `index.php` |
| Événements | `events.php` |
| Services | `marketplace.php` |
| Destinations | `destinations.php` |
| Itinéraires et préférences | `planner.php` |
| Défis et récompenses | `challenges.php` |
| Statistiques (administrateur) | `index.php?page=statistics` |

Le bouton **FR / EN** se trouve dans l'en-tête du site et dans le menu d'administration.

### Tester un paiement

Aucune somme n'est débitée. Utilisez la carte `4242 4242 4242 4242`, une date future et un code quelconque. Le code de vérification arrive par e-mail : il faut donc configurer `config/mail.local.php`.

### Technologies et architecture

* **Serveur** : PHP orienté objet, modèle MVC, sans framework
* **Base de données** : MySQL / MariaDB avec PDO
* **Interface** : HTML, CSS, JavaScript
* **Outils externes** : PHPMailer, Leaflet et OpenStreetMap, API Gemini

```mermaid
flowchart TD
    A[Site public] --> C[Noyau commun : session, droits, menus, langue]
    B[Administration] --> C
    C --> D[Réservations]
    C --> E[Événements]
    C --> F[Services]
    C --> G[Destinations et itinéraires]
    C --> H[Défis]
    C --> I[Avis]
    D & E & F & G & H & I --> J[(MySQL / MariaDB)]
```

```
index.php, events.php, planner.php...   points d'entrée
controllers/  models/  views/           comptes, réservations, administration
modules/                                événements, services, voyages, défis, avis
core/                                   configuration, session, menus, langue
chatbot/                                assistant de discussion
database/                               scripts SQL
lang/                                   traduction anglaise
public/                                 styles, scripts et images
```

### Sécurité

* Requêtes préparées avec PDO
* Mots de passe hachés, avec 8 caractères minimum dont une lettre, un chiffre et un symbole
* Compte bloqué 15 minutes après 5 essais de connexion incorrects
* Accès aux pages selon le rôle

Les règles de gestion et les choix d'intégration sont détaillés dans la [documentation technique](docs/TECHNIQUE.md).

## Contributions

Nous remercions tous ceux qui ont contribué à ce projet !

### Contributeurs

- [taz-devp](https://github.com/taz-devp) - Réservations, hôtels, restaurants et paiement ; informations personnelles
- [ayoubarouaxx](https://github.com/ayoubarouaxx) - Itinéraires et préférences ; inscription ; intégration finale
- [yeeesmiine](https://github.com/yeeesmiine) - Destinations et points d'intérêt ; connexion
- [bhyasmine01-oss](https://github.com/bhyasmine01-oss) - Événements et festivals ; base de données et authentification
- [nlabidi49-gif](https://github.com/nlabidi49-gif) - Services (marketplace)
- [ayoubat484-byte](https://github.com/ayoubat484-byte) - Défis et récompenses
- [zoubahaddad0-dev](https://github.com/zoubahaddad0-dev) - Avis et signalements

Projet encadré par Mme **Sarra Abidi**.

Si vous souhaitez contribuer, suivez les étapes ci-dessous pour faire un **fork**, créer une nouvelle branche et soumettre une **pull request**.

### Comment contribuer ?

1. **Fork le projet** : allez sur la page GitHub du projet et cliquez sur le bouton **Fork** pour créer une copie dans votre compte.

2. **Clonez votre fork** :

   ```bash
   git clone https://github.com/votre-utilisateur/Esprit-PIDEV-2A3-2026-TUNIQUEST.git
   cd Esprit-PIDEV-2A3-2026-TUNIQUEST
   ```

3. **Créez une branche** :

   ```bash
   git checkout -b ma-fonctionnalite
   ```

4. **Enregistrez et envoyez vos modifications** :

   ```bash
   git add .
   git commit -m "Ajouter ma fonctionnalité"
   git push origin ma-fonctionnalite
   ```

5. **Ouvrez une pull request** vers la branche `main` et décrivez vos changements.

## Licence

Ce projet est sous la licence **MIT**. Pour plus de détails, consultez le fichier [LICENSE](./LICENSE).

### Détails sur la licence MIT

La licence MIT est une licence de logiciel libre. Elle permet d'utiliser, de modifier et de redistribuer le code, à condition de conserver l'avis de copyright et le texte de la licence. Le logiciel est fourni sans garantie.

### Éléments externes

Ces éléments gardent leur propre licence :

* Modèle du site : *Montana* par Colorlib (CC BY 3.0)
* Modèle de l'administration : *Rhombus* par ThemeWagon (MIT)
* Envoi d'e-mails : PHPMailer (LGPL 2.1)
* QR code : *QRCode for PHP* par Kazuhiko Arase (MIT)
* Photos : Wikimedia Commons, auteurs et licences sur la page `index.php?page=credits`
