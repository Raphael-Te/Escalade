# Topo Escalade Cotentin

Prototype associatif pour repérer les sites d'escalade du Cotentin, consulter leurs topos et proposer de nouvelles voies ou blocs.

## Fonctionnalités

- Carte Leaflet avec filtres par environnement (extérieur/intérieur) et discipline (voie/bloc).
- Sites extérieurs de démonstration et salles intérieures référencées dans [`topos.json`](./topos.json).
- Formulaire public de proposition d'un topo, avec lien HTTPS facultatif vers son image.
- File de modération : une proposition n'est pas publiée avant vérification par l'association.
- Page d'administration PHP pour approuver ou refuser les propositions.
- Les topos approuvés sont ajoutés au catalogue JSON, que la carte recharge.

## Salles intérieures référencées

Les trois murs de Baquesne, Digosville et Flamanville sont listés par le [Club Alpin Français du Cotentin](https://cotentin.ffcam.fr/infos.html). Ils sont utilisés lors de créneaux associatifs et ne sont pas présentés comme des salles en accès libre.

[The Roof Cherbourg](https://www.theroofcherbourg.com/) est à Martinvast. Ses horaires, tarifs et conditions d'accès peuvent changer : consultez directement la salle avant de vous déplacer.

Les emplacements et pratiques ont été relevés sur les pages officielles citées dans [`topos.json`](./topos.json). Vérifiez toujours les informations auprès des structures concernées.

## Démarrer en local

Le site utilise des bibliothèques et fonds de carte chargés depuis Internet. Il faut PHP 8.1 ou plus récent pour envoyer et modérer les propositions.

Depuis la racine du projet :

```bash
mkdir -p "$HOME/topo-data"
export TOPO_STORAGE_DIR="$HOME/topo-data"
export TOPO_ADMIN_PASSWORD='remplacer-par-un-secret-long-et-unique'
php -S 127.0.0.1:8000
```

- Site : [http://127.0.0.1:8000](http://127.0.0.1:8000)
- Modération : [http://127.0.0.1:8000/admin.php](http://127.0.0.1:8000/admin.php)

Le mot de passe doit comporter au moins 16 caractères. Ne le mettez jamais dans le dépôt. Le dossier `TOPO_STORAGE_DIR` doit exister, être accessible en écriture par PHP et rester **hors du dossier public du site** ; il contient les propositions en attente.

## Hébergement

GitHub Pages ne peut pas exécuter PHP. Pour utiliser le formulaire et l'administration, déployez le projet sur un hébergement compatible PHP 8.1+ et HTTPS, configurez les variables d'environnement `TOPO_STORAGE_DIR` et `TOPO_ADMIN_PASSWORD`, et donnez au serveur le droit d'écrire dans `topos.json`.

L'approbation met à jour `topos.json` sur le serveur afin que la carte affiche le topo. Cette modification n'est pas automatiquement renvoyée vers GitHub : prévoyez une synchronisation/déploiement adapté avant une mise en production.

## Modération et sécurité

1. Le visiteur choisit un site, décrit la voie ou le bloc, ajoute une cotation, un état et éventuellement un lien d'image HTTPS.
2. `api.php` valide les champs et enregistre la suggestion dans `TOPO_STORAGE_DIR/pending-topos.json`, hors du dossier public.
3. Un bénévole se connecte sur `admin.php`, vérifie l'existence du topo, l'accès au site, l'état d'ouverture et les droits sur l'image, puis approuve ou refuse.
4. Une approbation ajoute le topo à `topos.json`, utilisé par la carte.

Le panneau d'administration utilise une session protégée, un jeton CSRF, une limite de tentatives par session et un mot de passe configuré côté serveur. En production, ajoutez aussi une limitation de débit au niveau de l'hébergeur ou du reverse proxy. Utilisez HTTPS et n'exposez jamais le dossier de stockage.

## Structure

```text
.
├── index.html   # Carte, filtres et formulaire de proposition
├── topos.json   # Catalogue publié des sites et topos
├── api.php      # Validation et réception des propositions
├── admin.php    # Authentification et modération
├── storage.php  # Stockage JSON verrouillé et configuration
└── README.md
```

## Sources et données

- [The Roof Cherbourg](https://www.theroofcherbourg.com/)
- [Club Alpin Français du Cotentin — lieux et horaires](https://cotentin.ffcam.fr/infos.html)
- [OpenStreetMap — attribution](https://www.openstreetmap.org/copyright)

Les quatre sites extérieurs et leurs itinéraires de démonstration dans le catalogue sont fictifs : ne les utilisez pas pour préparer une sortie. Les salles intérieures sont des structures réelles, mais les informations pratiques doivent être confirmées sur leurs sites respectifs. Avant toute publication, vérifiez l'autorisation de diffuser les images, noms, cotations et accès.
