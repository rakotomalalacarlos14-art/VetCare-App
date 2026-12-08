# VetCare – Niveau 1 (flightphp-1)

Socle de l'application : inscription, connexion, rôles et gestion des clients.

Technologies : FlightPHP 3 + SQLite.

## Prérequis

- PHP 8.1 ou plus, avec l'extension `pdo_sqlite` (vérifier avec `php -m | grep sqlite`)
- Composer 2

## Installation et lancement

```bash
cd flightphp-1
composer install                      # installe FlightPHP dans vendor/
php -S localhost:8000 -t public       # lance le serveur de développement
```

Ouvrir ensuite <http://localhost:8000> dans le navigateur.

## Organisation des fichiers

| Fichier / dossier | Rôle |
| --- | --- |
| `public/index.php` | Point d'entrée unique : déclare les routes et lance Flight |
| `public/css/style.css` | Style commun |
| `app/helpers.php` | Fonctions utiles partout : `e()` (échapper le HTML), `render()` (afficher une vue dans la mise en page), `flash()` (message de succès/erreur) |
| `app/models/` | Accès à la base (requêtes SQL), ex. `ClientModel.php` |
| `app/controllers/` | Reçoivent la requête, appellent le modèle, choisissent la vue, ex. `ClientController.php` |
| `app/views/` | Pages HTML ; `layout.php` est la mise en page commune (en-tête, menu, messages) |
| `database/` | `schema.sql`, `seed.sql`, `init.php` (création de la base), `connection.php` (PDO) |
| `composer.json` | Liste des dépendances du projet (FlightPHP) |
| `composer.lock` | Versions exactes installées, pour que les deux membres aient les mêmes |
| `vendor/` | Bibliothèques installées par Composer (non versionné) |

## Routes disponibles

| Méthode | Adresse | Écran | Responsable |
| --- | --- | --- | --- |
| GET | `/` | Accueil | — |
| GET | `/clients` | Liste des clients (`?page=2`) | membre 1 |
| GET | `/clients/@id` | Fiche détail d'un client et de ses animaux | membre 1 |
| GET | `/clients/nouveau` | Formulaire de création | membre 2 |
| POST | `/clients` | Enregistrement d'un nouveau client | membre 2 |
| GET | `/clients/@id/modifier` | Formulaire de modification | membre 2 |
| POST | `/clients/@id` | Enregistrement des modifications | membre 2 |
| GET | `/clients/@id/supprimer` | Page de confirmation de suppression | membre 2 |
| POST | `/clients/@id/supprimer` | Suppression logique (`deleted_at`) | membre 2 |
| — | toute autre adresse, ou id inexistant | Page 404 « Page introuvable » | — |

## Base de données SQLite

### Modèle de données (MCD)

![MCD de VetCare](modele_dessin/MCD.png)

Fichier image : [`modele_dessin/MCD.png`](modele_dessin/MCD.png). Le même modèle, avec le type de chaque colonne, est décrit dans [`database/modele.md`](database/modele.md).

### Création de la base

Les fichiers `schema.sql` et `seed.sql` permettent de créer une base locale de démonstration. Depuis `flightphp-1/` (seul PHP est nécessaire, pas la commande `sqlite3`) :

```bash
php database/init.php            # crée database/vetcare.sqlite (schema.sql puis seed.sql)
php database/init.php --reset    # supprime la base existante et la recrée
php -r '$pdo = require "database/connection.php"; echo "Clients : " . $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn() . PHP_EOL;'
```

Sans `--reset`, le script refuse d'écraser une base existante. La base `.sqlite` est ignorée par Git. Le jeu de démonstration contient le compte fictif `demo@example.com`, mot de passe `password` ; il ne doit pas être utilisé en production. Les prix sont exprimés en ariary entiers. La connexion PDO active les clés étrangères ; la validation et les droits seront implémentés avec les fonctionnalités correspondantes.
