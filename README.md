# Mélèze

Le site WordPress clés en main d'une résidence, pour les associations de propriétaires et les conseils syndicaux : accès réservé, documents protégés, demandes d'accès, e-mail à chaque nouvel article, et un design calme et lisible.

## Installer

1. Télécharger `meleze-x.y.z.zip` dans la [dernière version](https://github.com/Leonigas/meleze_wp_theme/releases/latest).
2. Dans WordPress : Extensions > Ajouter > Téléverser, puis Activer. Le thème est à l'intérieur.
3. Ouvrir Mélèze > Installation et remplir le formulaire.

Il faut WordPress 6.6, PHP 8.0 et un serveur Apache ou LiteSpeed. Sur nginx, l'écran « État du site » donne la règle à ajouter.

## Mises à jour

Chaque site lit `version.json` dans la dernière version publiée ici, deux fois par jour. Ce fichier est signé (Ed25519) et contient l'empreinte du zip. Un site refuse une annonce mal signée, un fichier modifié ou une version plus ancienne. La clé privée n'est pas dans ce dépôt.

## Publier une version

1. Augmenter `Version` et `COPRO_VERSION` dans `copro-residence/copro-residence.php`, et `Version` dans `theme/calme-copropriete/style.css` si le thème a changé.
2. `python3 build.py theme/calme-copropriete copro-residence <sortie> <clé-privée.pem> "" "Notes de version"`
   Le dossier de la clé contient aussi `mots-interdits.txt`, les noms à ne jamais publier.
3. Créer la version `vX.Y.Z` avec le zip et `version.json`. Ne pas la publier avant que les deux fichiers y soient.

## Licence

GPL, version 2 ou ultérieure. Police Archivo : licence SIL Open Font.
