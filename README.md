# Résidence en ligne

Le site WordPress clés en main d'une résidence, pour les associations de propriétaires et les conseils syndicaux : accès réservé, documents protégés, demandes d'accès, contenus réservés au conseil, e-mail à chaque nouvel article, calendrier, signalements, sondages, contrats avec rappel avant l'échéance et registre des décisions pour le conseil, et un design calme et lisible.

## Installer

1. Télécharger `residence-en-ligne-x.y.z.zip` dans la [dernière version](https://github.com/Leonigas/meleze_wp_theme/releases/latest).
2. Dans WordPress : Extensions > Ajouter > Téléverser, puis Activer. Le thème est à l'intérieur.
3. Ouvrir Résidence en ligne > Installation et remplir le formulaire.

Il faut WordPress 6.6, PHP 8.0 et un serveur Apache ou LiteSpeed. Sur nginx, l'écran « État du site » donne la règle à ajouter.

### Un site déjà en service

Si le site utilise Ultimate Member, l'extension ne change rien quand on l'active. L'écran Résidence en ligne > Reprise du site reprend les comptes (identifiant, mot de passe, appartement, photo) et le choix de recevoir ou non l'e-mail des articles, garde les textes et l'identité, puis désactive Ultimate Member. Un bouton permet de revenir en arrière. Faire une sauvegarde complète avant.

## Mises à jour

Chaque site lit `version.json` dans la dernière version publiée ici, deux fois par jour. Ce fichier est signé (Ed25519) et contient l'empreinte du zip. Un site refuse une annonce mal signée, un fichier modifié ou une version plus ancienne. La clé privée n'est pas dans ce dépôt.

### Le thème seul, avec un thème enfant

Un site qui a déjà ses propres extensions de comptes et d'e-mails peut utiliser le thème sans l'extension Résidence en ligne. Le thème lit alors la même annonce signée et se met à jour lui-même, si les mises à jour automatiques sont activées pour lui dans Apparence > Thèmes. Si l'accueil ne s'affiche plus après une mise à jour, l'ancienne version est remise.

Les photos, le logo et les textes de la résidence vont dans un thème enfant (`Template: calme-copropriete`) qui ajoute son identité avec le filtre `calme_identites`. Ce thème enfant n'est pas publié ici et les mises à jour n'y touchent pas.

## Publier une version

1. Augmenter `Version` et `COPRO_VERSION` dans `copro-residence/copro-residence.php`, et mettre le même numéro dans le thème : `Version` dans `style.css` et `CALME_VERSION` dans `functions.php`.
2. `python3 build.py theme/calme-copropriete copro-residence <sortie> <clé-privée.pem> "" "Notes de version"`
   Le dossier de la clé contient aussi `mots-interdits.txt`, les noms à ne jamais publier.
3. Créer la version `vX.Y.Z` avec le zip et `version.json`. Ne pas la publier avant que les deux fichiers y soient.

## Licence

GPL, version 2 ou ultérieure. Police Archivo : licence SIL Open Font. Photos d'exemple : CC0, sources dans `copro-residence/exemples/CREDITS.txt`.
