# Topo Escalade Cotentin

Prototype associatif pour repérer les sites d'escalade du Cotentin, consulter leurs topos et proposer de nouvelles voies ou blocs.

## Fonctionnalités

- Carte interactive Leaflet sur fond OpenStreetMap, cadrée sur l’ensemble du Cotentin, avec marqueurs par coordonnées : cercles verts pour les voies extérieures, orange pour les blocs et carrés bleus avec pictogramme de bâtiment pour les salles intérieures. Si Leaflet ou les tuiles ne sont pas disponibles, une carte schématique de secours reste affichée.
- Filtres par environnement (extérieur/intérieur) et discipline (voie/bloc).
- Catalogue des sites référencés dans [topos.json](./topos.json).
- Formulaire public de proposition d'un topo, avec lien HTTPS facultatif vers son image.
- File de modération : une proposition n'est pas publiée avant vérification par l'association.
- Page d'administration PHP pour approuver ou refuser les propositions.
- Les topos approuvés sont ajoutés au catalogue JSON, que la carte recharge.

## Sites référencés

### Salles intérieures

- **ARCADE Escalade**, salle de bloc à Sideville. L'adresse est référencée par la FFME ; les horaires et modalités d'accès sont à confirmer auprès du club. La salle n'est pas indiquée comme libre d'accès.
- **The Roof Cherbourg**, à Martinvast. Salle commerciale ; vérifiez horaires, tarifs et conditions auprès de l'établissement.
- **Murs de Baquesne, Digosville et Flamanville**, utilisés sur les créneaux associatifs du Club Alpin Français du Cotentin. Ce ne sont pas des salles en accès libre.

### Sites extérieurs

- **Bloc :** Le Bois des Roches (Rocheville) et la Forêt de Sideville.
- **Voie :** La Roche qui Pend et Landemer / Castel Vendon.

Les sites extérieurs sont ajoutés sans voie ni bloc détaillé : les listes routes restent vides tant que les topos et tracés n'ont pas été fournis ou validés. Certains marqueurs (notamment le centre du Bois des Roches et La Juliennerie pour ARCADE) sont approximatifs et ne désignent pas nécessairement un accès ou un secteur de grimpe. Le fond OpenStreetMap ne remplace pas un topo : vérifiez les informations d'accès et les conditions du site avant toute sortie.

## Sources et données

- [ARCADE Escalade — fiche club FFME](https://www.ffme.fr/club/4232/) et [salle de bloc de Sideville — fiche SAE FFME](https://www.ffme.fr/sae-fiche/4363/).
- [Club Alpin Français du Cotentin — lieux et horaires](https://cotentin.ffcam.fr/infos.html) : repères de la Roche qui Pend et du Castel Vendon (Landemer), ainsi que murs intérieurs.
- [The Roof Cherbourg](https://www.theroofcherbourg.com/).
- [Caffmeux — Rocheville](https://sites.google.com/view/caffmeux/escalade-en-normandie/rocheville) et [topo de Sideville](https://escalade-normandie.com/wp-content/uploads/2018/07/topo-sideville-v2.pdf).
- [Camptocamp — Sideville](https://www.camptocamp.org/waypoints/109498) : repère du site de bloc, sous licence [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/).
- [Tourisme en Cotentin — La Roche qui Pend](https://www.encotentin.fr/loisirs/falaise-de-la-fauconniere-et-la-roche-qui-pend/).
- [OpenStreetMap — attribution](https://www.openstreetmap.org/copyright) pour le fond de carte et les repères issus de cette source.

Les informations d'accès, d'ouverture et d'équipement peuvent évoluer. Avant publication, vérifiez les données auprès des associations ou gestionnaires et assurez-vous d'avoir le droit de diffuser les images, noms et cotations.

## Démarrer en local

L'interface est écrite en HTML, CSS et JavaScript natifs ; Leaflet 1.9.4 est chargé depuis cdnjs et les tuiles depuis OpenStreetMap. Aucun paquet npm n'est nécessaire. Une connexion Internet est requise pour le fond OSM ; si Leaflet ou les tuiles ne chargent pas, la carte schématique de secours s'affiche et les filtres ainsi que le catalogue restent utilisables. Le catalogue est chargé avec `fetch`, donc le site doit être servi en HTTP (ne pas ouvrir directement `index.html` en `file://`). Les marqueurs peuvent être approximatifs : la carte ne remplace pas un topo de référence.

### Aperçu statique

Pour afficher la carte, le catalogue et les filtres sans activer le formulaire :

```bash
python3 -m http.server 8000
```

Ouvrez [http://127.0.0.1:8000](http://127.0.0.1:8000). Le formulaire de proposition et la modération nécessitent le backend PHP décrit ci-dessous.

### Formulaire et modération

PHP 8.1 ou plus récent est nécessaire pour envoyer et modérer les propositions. Depuis la racine du projet :

```bash
mkdir -p "$HOME/topo-data"
export TOPO_STORAGE_DIR="$HOME/topo-data"
export TOPO_ADMIN_PASSWORD="remplacer-par-un-secret-long-et-unique"
php -S 127.0.0.1:8000
```

- Site : [http://127.0.0.1:8000](http://127.0.0.1:8000)
- Modération : [http://127.0.0.1:8000/admin.php](http://127.0.0.1:8000/admin.php)

Le mot de passe doit comporter au moins 16 caractères. Ne le mettez jamais dans le dépôt. Le dossier `TOPO_STORAGE_DIR` doit exister, être accessible en écriture par PHP et rester **hors du dossier public du site** ; il contient les propositions en attente.

## Hébergement

GitHub Pages peut afficher la version statique, mais ne peut pas exécuter PHP : le formulaire et l'administration nécessitent un hébergement compatible PHP 8.1+ et HTTPS. Configurez les variables d'environnement `TOPO_STORAGE_DIR` et `TOPO_ADMIN_PASSWORD`, et donnez au serveur le droit d'écrire dans `topos.json`.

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
├── index.html   # Carte Leaflet, filtres et formulaire de proposition
├── topos.json   # Catalogue publié des sites et topos
├── api.php      # Validation et réception des propositions
├── admin.php    # Authentification et modération
├── storage.php  # Stockage JSON verrouillé et configuration
└── README.md
```
