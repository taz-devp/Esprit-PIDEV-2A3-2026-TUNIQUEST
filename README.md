# TuniQuest – Destinations & Points of Interest Module

Web module of **TuniQuest**, a tourism platform dedicated to discovering Tunisia.
Developed as part of the integrated web project at **Esprit School of Engineering** by the **YallaDev** team.

## Features

### Front Office
- Destination list with images, descriptions, prices and number of points of interest
- Interactive map (Leaflet and OpenStreetMap)
- Destination comparison
- Destination detail page with its points of interest

### Back Office
- Create, read, update and delete destinations
- Destination search
- Create, read, update and delete points of interest
- Overview dashboard
- Admin-only access using sessions and role checks

## Technologies
- PHP (object-oriented, MVC) with PDO prepared statements
- MySQL
- HTML, CSS, JavaScript, Bootstrap, jQuery
- Git and GitHub

## Project structure
```
voyage/
├── assets/        CSS, JavaScript and images
├── config/        Database connection and flash messages
├── controllers/   Application logic
├── models/        Database queries
├── views/         Front Office, Back Office and layouts
└── index.php      Entry point and routing
```

## Installation
1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy the project into the `htdocs` folder.
3. In phpMyAdmin, create a database named `voyage_db` and import the project's SQL file.
4. Check the connection settings in `config/Database.php`.
5. In `index.php`, set `BASE_URL` to the path of the `voyage` folder, for example:
   ```php
   define('BASE_URL', '/destinationn/voyage/');
   ```
6. Open `http://localhost/destinationn/voyage/index.php`.

## Usage
- Visitors: `index.php`
- Administrator: `index.php?action=signin`

## Teacher
Ms. Sara Abidi
