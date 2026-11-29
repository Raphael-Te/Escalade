# Topo Escalade Cotentin

Prototype de site associatif pour découvrir les sites d'escalade du Cotentin et consulter leurs voies ou blocs.

> **Données fictives :** les sites, emplacements, voies, cotations et statuts présents dans cette version sont uniquement des exemples d'interface. Ils ne constituent pas un topo et ne doivent pas être utilisés pour préparer une sortie. Remplacez-les par des informations vérifiées et publiables avant toute mise en ligne.

## Fonctionnalités du prototype

- Carte interactive basée sur Leaflet et les fonds OpenStreetMap.
- Filtre des sites par type : voie ou bloc.
- Fiche du site sélectionné et liste de lignes avec cotation, longueur ou nombre de mouvements et état d'ouverture.
- Schémas de tracés illustratifs générés dans la page.
- Mise en page adaptée aux écrans mobiles.

## Lancer le site en local

La carte et les bibliothèques Leaflet sont chargées depuis Internet. Une connexion est donc nécessaire.

Depuis la racine du projet, lancez un serveur statique, par exemple avec Python :

```bash
python3 -m http.server 8000
```

Puis ouvrez [http://localhost:8000](http://localhost:8000).

## Technologies

- HTML, CSS et JavaScript sans étape de compilation.
- [Leaflet](https://leafletjs.com/) pour la carte.
- [OpenStreetMap](https://www.openstreetmap.org/copyright) pour le fond cartographique.

## Améliorations possibles

### Priorité avant une mise en ligne publique

1. **Collecter et valider les sites** avec l'association et les personnes qui gèrent les accès : coordonnées, statut, autorisations, stationnement, périodes de fermeture et consignes de sécurité.
2. **Remplacer les exemples** par des données vérifiées, avec une date de mise à jour et une personne référente.
3. **Vérifier les droits de publication** des topos, photos, tracés, noms et cotations. Ne pas publier d'accès sensibles sans accord.

### Évolutions fonctionnelles

- Séparer les données des pages dans un fichier JSON ou GeoJSON, avec une fiche par site et secteur.
- Ajouter une page détaillée par site : accès, approche, équipement, conditions, recommandations et liens utiles.
- Remplacer les tracés schématiques par des images ou topos autorisés, avec légende et crédits.
- Ajouter la recherche, les filtres par difficulté, longueur, orientation et état d'ouverture.
- Permettre à des bénévoles habilités de proposer une modification, avec validation avant publication.
- Ajouter une date de vérification et un moyen de signaler une information obsolète.
- Améliorer l'accessibilité : navigation clavier, contrastes, descriptions des tracés et alternatives à la carte.
- Prévoir une stratégie de sauvegarde et évaluer les conditions d'utilisation et limites de charge du fournisseur de cartes.

## Structure actuelle

```text
.
├── index.html   # Prototype interactif et données de démonstration
└── README.md    # Présentation, lancement et pistes d'évolution
```

## Contributions

Avant de proposer une information sur un site réel, vérifiez qu'elle peut être partagée et qu'elle ne compromet ni l'accès, ni la sécurité, ni la protection du milieu naturel. Les contributions au contenu devraient inclure une source ou une personne référente et une date de vérification.
