# Maquettes et charte graphique – VetCare

## Maquettes des écrans principaux

Les numéros orange renvoient aux explications sous chaque maquette.

| Écran | Maquette |
| --- | --- |
| Connexion | ![Connexion](01-connexion.svg) |
| Liste des clients | ![Liste des clients](02-liste-clients.svg) |
| Fiche client | ![Fiche client](03-fiche-client.svg) |
| Formulaire client | ![Formulaire client](04-formulaire-client.svg) |

## Charte graphique

| Élément | Choix | Pourquoi |
| --- | --- | --- |
| Couleur principale | Vert `#1b6b5a` (en-tête, boutons, liens) | Évoque la santé et la nature, adapté à une clinique vétérinaire |
| Couleur d'accent | Rouge `#b42318`, réservé à la suppression | Signale une action difficile à rattraper |
| Texte | `#1f2933` sur fond `#f7f9fa` ; texte secondaire `#52606d` | Lisible sans être un noir pur agressif |
| Police | Police système (`system-ui`) | Aucun téléchargement, lisible sur ordinateur et téléphone |
| Boutons | 3 niveaux au maximum : principal (vert), danger (rouge), lien simple | Hiérarchie claire des actions |
| Messages | Toujours une icône (✔ / ✖ / ⛔) en plus de la couleur | Compréhensible même sans distinguer les couleurs |
| Ton des messages | Phrases courtes, polies, qui disent quoi faire (« Veuillez corriger les champs indiqués. ») | Aucun message technique affiché à l'utilisateur |
| Zone tactile | Boutons de 44 px de haut au minimum | Utilisable au doigt sur téléphone |

## Contraste mesuré (norme WCAG 2.1, minimum 4,5:1 pour le texte)

| Couleurs | Contraste |
| --- | --- |
| Texte blanc sur vert (en-tête, boutons) | 6,37:1 ✔ |
| Liens verts sur blanc | 6,37:1 ✔ |
| Texte principal sur fond | 13,97:1 ✔ |
| Texte secondaire sur blanc | 6,46:1 ✔ |
| Texte blanc sur rouge (Supprimer) | 6,57:1 ✔ |
| Message de succès | 6,95:1 ✔ |
| Message d'erreur | 7,92:1 ✔ |

Calcul selon la formule de luminance relative du W3C : <https://www.w3.org/TR/WCAG21/#dfn-contrast-ratio>
