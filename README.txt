TOURIQUEST - MODULE CHALLENGES ET RECOMPENSES

Technologies : PHP, MySQL, HTML, CSS et JavaScript.

INSTALLATION (XAMPP)
1. Décompressez tourisme_module.zip.
2. Copiez le dossier tourisme_module dans C:\xampp\htdocs\
   (vous pouvez le renommer tourisme_module, sans changer les liens internes).
3. Lancez XAMPP Control Panel et démarrez Apache et MySQL.
4. Ouvrez http://localhost/phpmyadmin
5. Cliquez sur Importer, sélectionnez database.sql et exécutez l'import.
   Alternative : copiez le contenu de database.sql dans l'onglet SQL.
6. Ouvrez : http://localhost/tourisme_module/

Si vous avez déjà une base de données ou des tables avec le même nom,
faites une sauvegarde avant d'importer le SQL. Ce projet utilise sa propre
base tourisme_challenges, indépendante de vos autres modules.

FONCTIONNALITES
- Tableau de bord et indicateurs
- CRUD Challenge : créer, consulter, modifier, supprimer
- CRUD Récompense : créer, consulter, modifier, supprimer
- Contrôle des dates et valeurs, confirmations avant suppression
- Requêtes préparées PHP pour les opérations de modification
- Responsive : écran PC et mobile

STRUCTURE
config/database.php : connexion MySQL
challenge/ : pages du CRUD challenge
recompense/ : pages du CRUD récompense
assets/css/style.css : design et mise en page
assets/js/main.js : confirmation de suppression et aide dates
database.sql : création tables et données exemples
index.php : dashboard

POUR COMPRENDRE LE CRUD
Create : create.php, formulaire puis INSERT
Read : index.php, SELECT et affichage
Update : edit.php, formulaire puis UPDATE
Delete : delete.php, DELETE

NOTES PEDAGOGIQUES
- PK (Primary Key) : id unique de chaque ligne.
- mysqli : PHP utilise cette bibliothèque pour parler à MySQL.
- prepare / bind_param : transmettent les valeurs de façon sécurisée.
- htmlspecialchars : protège l'affichage des textes dans la page.
- CSS : styles, couleurs, responsive design.
- JS : demande une confirmation avant suppression.

VERSION DESIGN ANIMEE
- CSS : gradients, cartes interactives, hover effects, responsive design.
- JavaScript : reveal au scroll, compteur anime, confettis sur les boutons d'ajout.
- Les animations respectent le paramètre de réduction des animations du navigateur.
