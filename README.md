# VetCare – Gestion d'une clinique vétérinaire

Application web de gestion d'une clinique vétérinaire (clients, produits, prestations, commandes), réalisée en binôme avec **FlightPHP** et **SQLite**.

## Organisation du dépôt

| Dossier | Contenu |
| --- | --- |
| `flightphp-1/` | Niveau 1 : authentification, rôles, gestion des clients |
| `flightphp-2/` | Niveau 2 : produits, commandes, tri/recherche/filtres, tableau de bord, profil |
| `flightphp-3-1/` | Niveau 3, partie 1 : mot de passe oublié, vérification de l'e-mail, journal des actions, historique des statuts |
| `flightphp-3-2/` | Niveau 3, partie 2 : restauration depuis la corbeille, alertes du tableau de bord, préférences de l'utilisateur (langue, notifications) |
| `Travail à faire/` | Consignes et fichiers de suivi d'avancement |
| `docs/` | Note de recherche, charte graphique (`docs/charte.md`) et maquettes (`docs/maquettes/`) |

Modèle de données (MCD) : [`flightphp-1/modele_dessin/MCD.png`](flightphp-1/modele_dessin/MCD.png)

## Règles de travail du binôme

### Branches

- `main` : version stable uniquement. On n'y travaille jamais directement.
- `dev` : branche d'intégration, toujours fonctionnelle.
- `feature/<sujet>` : une branche par fonctionnalité, créée depuis `dev`
  (ex. `feature/liste-clients`, `feature/connexion`).
- Une branche `feature/...` est fusionnée dans `dev` une fois testée.
  `dev` est fusionnée dans `main` à chaque jalon (fin d'étape).

### Messages de commit

Format : `type: description courte au présent`

| Type | Usage | Exemple |
| --- | --- | --- |
| `feat` | Nouvelle fonctionnalité | `feat: liste paginée des clients` |
| `fix` | Correction de bug | `fix: page 404 pour un client inexistant` |
| `db` | Schéma ou données SQL | `db: ajout de la table customer` |
| `style` | Apparence, CSS | `style: couleurs de la charte` |
| `docs` | Documentation, fichiers d'avancement | `docs: mise à jour du README` |
| `refactor` | Réorganisation du code sans changer le comportement | `refactor: extraction du modèle Customer` |

### Bonnes pratiques

- Faire `git pull` avant de commencer à travailler.
- Faire de petits commits, un par changement logique.
- Ne jamais committer `vendor/`, la base `.sqlite` ou le fichier `.env`.
- Prévenir l'autre membre avant de modifier un fichier sur lequel il travaille.

## Installation et lancement

Les instructions d'installation, de lancement et les comptes de démonstration
sont décrits dans le [README du niveau 1](flightphp-1/README.md),
le [README du niveau 2](flightphp-2/README.md)
le [README du niveau 3, partie 1](flightphp-3-1/README.md)
et le [README du niveau 3, partie 2](flightphp-3-2/README.md).

Pour travailler sur les commandes, suivre le README du niveau 2 ; sa section
« Vérification complète de l'étape 2 » décrit les tests à relancer.
