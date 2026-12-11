# Charte graphique – VetCare

## Logo

<img src="../flightphp-2/public/img/logo.svg" alt="Logo VetCare : une patte blanche avec une croix, sur fond vert" width="96">

Une patte pour les animaux, une croix pour les soins. Le logo est toujours vert et blanc, sans déformation ni autre couleur. Fichier : `flightphp-2/public/img/logo.svg`. Il sert dans l'en-tête, à gauche du nom, et comme icône de l'onglet.

## Couleurs

| Rôle | Couleur | Utilisation |
| --- | --- | --- |
| Principale | Vert `#1b6b5a` | En-tête, boutons, liens, graphique. Évoque la santé et la nature. |
| Accent | Rouge `#b42318` | Uniquement pour supprimer, retirer ou annuler une commande. |
| Texte | `#1f2933` ; secondaire `#52606d` | Sur blanc ou sur le fond de page `#f7f9fa`. |
| Succès | `#155d33` sur `#e3f4ea` | Message après une action réussie. |
| Erreur | `#8a1c1c` sur `#fbe9e9` ; champ : `#a11` | Message d'erreur, champ à corriger. |

Contraste du texte : 6,03:1 au minimum (norme : 4,5:1). [Toutes les valeurs mesurées](maquettes/README.md).

## Texte et composants

- **Police :** celle du système (`system-ui`), sans téléchargement, 16 px.
- **Boutons, 3 niveaux :** vert (action principale), rouge (action difficile à rattraper), lien simple (« Annuler », « Réinitialiser »).
- **Boutons et champs :** 44 px de haut au minimum, pour le doigt. Coins arrondis de 4 px.
- **Clavier :** contour vert de 3 px sur l'élément actif.
- **Téléphone :** une seule colonne. Les tableaux glissent vers la gauche, une ombre indique la suite.

## Ton des messages

On vouvoie. Les phrases sont courtes, sans mot technique. On dit ce qui s'est passé, puis ce qu'il faut faire. Une icône et un mot accompagnent toujours la couleur (✔ Succès, ✖ Erreur).

| Situation | À écrire | À éviter |
| --- | --- | --- |
| Succès | « Le client a été créé. » | « OK », « Opération réussie » |
| Champ à corriger | « La date de fin doit être égale ou postérieure à la date de début. » | « Date invalide » |
| Accès refusé | « Elle est réservée au rôle « Gestionnaire » ou supérieur. » | « Erreur 403 » |
| Liste vide | « Cliquez sur « Nouveau client » pour enregistrer le premier propriétaire. » | « Aucune donnée » |
| Panne | « Réessayez dans quelques instants. » | Un message de PHP ou de la base |
