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
| `composer.json` | Liste des dépendances du projet (FlightPHP) |
| `composer.lock` | Versions exactes installées, pour que les deux membres aient les mêmes |
| `vendor/` | Bibliothèques installées par Composer (non versionné) |

## Routes disponibles

| Méthode | Adresse | Résultat |
| --- | --- | --- |
| GET | `/` | Affiche « Hello VetCare ! » |
| GET | `/hello/@name` | Affiche « Hello `nom` ! » |
| — | toute autre adresse | Page 404 « Page introuvable » |

## Base de données SQLite

Le modèle complet se trouve dans `database/modele.md`. Les fichiers `schema.sql` et `seed.sql` permettent de créer une base locale de démonstration. Depuis `flightphp-1/` (seul PHP est nécessaire, pas la commande `sqlite3`) :

```bash
php database/init.php            # crée database/vetcare.sqlite (schema.sql puis seed.sql)
php database/init.php --reset    # supprime la base existante et la recrée
php -r '$pdo = require "database/connection.php"; echo "Clients : " . $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn() . PHP_EOL;'
```

Sans `--reset`, le script refuse d'écraser une base existante. La base `.sqlite` est ignorée par Git. Le jeu de démonstration contient le compte fictif `demo@example.com`, mot de passe `password` ; il ne doit pas être utilisé en production. Les prix sont exprimés en ariary entiers. La connexion PDO active les clés étrangères ; la validation et les droits seront implémentés avec les fonctionnalités correspondantes.
