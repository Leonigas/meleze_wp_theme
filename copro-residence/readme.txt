=== Résidence en ligne ===
Requires at least: 6.6
Requires PHP: 8.0
License: GPLv2 or later

Le site clés en main d'une résidence : accès réservé, documents protégés, demandes d'accès, e-mail à chaque nouvel article, calendrier, signalements, sondages, contrats et décisions du conseil, contact et assistant d'installation.

== Installation ==
1. Extensions > Ajouter > Téléverser, puis Activer.
2. Résidence en ligne > Installation : remplir le formulaire. Le thème est fourni et s'installe tout seul.
3. Résidence en ligne > État du site : régler chaque ligne qui n'est pas « Bon ».

== À savoir ==
* La protection des fichiers demande Apache ou LiteSpeed. Sur nginx, l'état du site donne la règle à ajouter.
* Désactiver l'extension rend les fichiers inaccessibles, pour ne jamais les exposer. La supprimer retire cette protection.
* Un e-mail part cinq minutes après la publication d'un article, par groupes de 50. Une case de l'éditeur permet de ne pas l'envoyer.
* Les mises à jour s'installent seules et sont signées par l'éditeur. Le thème fourni suit l'extension : ne modifiez pas ses fichiers, utilisez Personnaliser.
* « Qui peut lire ? » se choisit dans l'éditeur de chaque page ou article : tout le monde, les copropriétaires, ou le conseil seulement. Les fichiers joints suivent ce choix.
* Pour donner accès aux contenus du conseil : Résidence en ligne > Copropriétaires > Mettre au conseil.
* Les dates et les sondages s'ajoutent dans le menu Résidence en ligne. Les signalements se suivent sur le site, page Signalements.
* Le calendrier montre un mois à la fois, avec les dates sur leurs jours. Une date de plusieurs jours y forme une barre.
* Les contrats et les décisions se remplissent sur le site, pages Contrats et Décisions. Seul le conseil les voit. Le rappel d'un contrat part une fois par échéance, au conseil, aux gestionnaires et à l'e-mail de contact.
* Les menus se choisissent à l'étape 4 de l'installation : 25 rubriques et 5 pages de service. Relancer l'assistant pour en ajouter. Décocher une rubrique déjà créée ne la supprime pas : la retirer dans Apparence > Menus.
* Affiche d'accès : Résidence en ligne > Affiche d'accès crée une feuille A4 à imprimer, avec un QR code et le code de résidence. Le code aide à vérifier une demande, il n'ouvre jamais l'accès.
* Site déjà en service avec Ultimate Member : l'extension ne change rien à l'activation. Résidence en ligne > Reprise du site montre ce qui va changer, reprend les comptes et les choix d'e-mails de MailPoet, et permet de revenir en arrière.
* Une réponse à un signalement peut indiquer le prestataire et la date prévue. Tous les copropriétaires les voient.
* Après une mise à jour depuis la version 1.7 ou avant, relancer l'assistant pour créer les pages qui manquent, dont Contrats et Décisions.
* Un appartement s'écrit en chiffres, ou en chiffres et lettres : 01, A01, C101. Une saisie plus ancienne reste telle quelle tant qu'elle n'est pas modifiée.
* L'appartement est obligatoire. Un copropriétaire qui n'en a pas est conduit à « Mon compte » pour le donner, puis à la page qu'il demandait. Les gestionnaires ne sont pas concernés.
* Un gestionnaire peut saisir les appartements dans Résidence en ligne > Copropriétaires, et dans la fiche d'un compte (Utilisateurs).
* Chacun change son adresse e-mail dans « Mon compte », avec son mot de passe. La nouvelle adresse ne sert qu'après l'ouverture du lien qu'elle reçoit, valable deux jours.
* Pour une démonstration : relancer l'assistant et cocher le contenu, les images et les coordonnées d'exemple. « Retirer le contenu d'exemple », dans l'état du site, remet vos images et vos coordonnées.

== Crédits ==
* QR code : qrcode-generator 2.0.4, Kazuhiko Arase, licence MIT (assets/qrcode.js).
* Photos d'exemple : licence CC0, sources dans exemples/CREDITS.txt. Logos d'exemple : créés pour ce projet.
