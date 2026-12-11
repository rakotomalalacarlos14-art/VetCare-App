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

Mesuré le 11/12/2026 avec l'outil axe-core 4.10.2 dans Chrome, sur 28 pages ou états de l'application du niveau 2 (listes, fiches, formulaires avec erreurs, messages, infobulles du graphique). Aucun texte n'est sous le minimum. La valeur la plus basse est 6,03:1.

| Couleurs | Contraste |
| --- | --- |
| Liens verts `#1b6b5a` sur le fond de page `#f7f9fa` | 6,03:1 ✔ |
| Texte secondaire `#52606d` sur le fond de page | 6,11:1 ✔ |
| Texte blanc sur vert (en-tête, boutons) et liens verts sur blanc | 6,36:1 ✔ |
| Texte secondaire `#52606d` sur blanc, et exemple écrit dans un champ vide | 6,45:1 ✔ |
| Texte blanc sur rouge `#b42318` (Supprimer) | 6,57:1 ✔ |
| Résumé des erreurs `#a11` sur `#fdf1f1` | 6,80:1 ✔ |
| Message de succès `#155d33` sur `#e3f4ea` | 6,95:1 ✔ |
| Message d'erreur `#8a1c1c` sur `#fbe9e9` | 7,92:1 ✔ |
| Texte principal `#1f2933` sur le fond de page | 13,97:1 ✔ |

Éléments sans texte (minimum 3:1) : bordure des champs 4,66:1, contour au clavier 6,03:1, barres du graphique 6,37:1.

**Défaut trouvé et corrigé :** « ← Précédent » et « Suivant → », quand ils sont désactivés, étaient en gris clair `#9aa5b1` (2,36:1). Ils utilisent maintenant le texte secondaire `#52606d` (6,11:1) et se distinguent par l'absence de soulignement.

Formule du contraste (W3C) : <https://www.w3.org/TR/WCAG21/#dfn-contrast-ratio>
