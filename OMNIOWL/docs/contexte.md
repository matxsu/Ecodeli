Ce site web sera déployé sur un Debian dans un dossier "/var/www/GIT/Projet-Annuel-ESGI2" et sera hébergé sur un NGINX. Ce serveur est connecté dans le dossier en question avec un github sur la branche master, tout changement effectué dans le dossier de cet ordinateur (windows 11) sera reflété sur le debian dans le dossier /var/www/GIT/Projet-Annuel-ESGI2. Il est impératif pour le bon fonctionnement du site web d'avoir comme propriétaire de tous les sous dossier étant user-00:www-data et que les droits soient en 775.

Cette web app servira de solution de CrowShipping (livraison avec la participations de plusieurs particuliers tiers). La société EcoDeli (fictive) nous demande d'intégrer dans cette solution la possibilité de faire des prestations de services différents (promenade des chiens pendant un abscence, tonte de gazon, trajets de personnes, etc...).

Une application Android sera à développer qui permettra aux utilisateurs de voir leurs livraison en cours, de voir leur calendrier avec leurs rdv dedans. Cette application servira aussi aux livreurs / prestataires de voir leurs livraisons/prestations dans leur calendrier. De plus via cette application, le livreur pourra authentifier son action avec son jeton NFC que l'utilisateur scannera en sa présence.

Il y a besoin de faire une interface pour chaque type de comptes :

- Particulier --> Peut poster des annonces de livraisons, de prestations et de trajets que les prestataires et les livreurs pourront voir sur leur pages et décider d'accepter une annonce.
- Prestataire --> Peut accepter une annonce de prestation
- Livreur --> Peut accepter une annonce de livraisons ou de trajets (Leux deux requierent d'un permis vérifié)
- Commerçant --> Peut proposer de la vente de produits qui seront livrés par des livreurs du sites. Il peut aussi avoir un magasin physique et de prposer à ses clients un "laissé de chariots" (ça consiste en l'achat de matériel dans un magasin qui seront livrés après coup chez le client).
- Admin --> Peut tout voir et tout gérer.

Un particulier peut devenir un prestataire (via une demande) et/ou un livreur (via demande plus vérification permis de conduire). En revanche un particulier ne peut pas devenir un commerçant et vice-versa.
