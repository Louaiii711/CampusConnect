
# CampusConnect — EPSI Lille

## Présentation du projet

CampusConnect est une application web réalisée dans le cadre
du projet transversal de première année (B1) à l'EPSI Lille.

Elle permet de centraliser les entreprises partenaires de
l'école ainsi que les offres de stage et d'alternance
destinées aux étudiants.

## Fonctionnalités

- Connexion et déconnexion
- Trois profils utilisateurs
- Tableau de bord avec statistiques
- Ajout, consultation, modification et suppression des entreprises
- Ajout, consultation, modification et suppression des offres
- Recherche et filtres
- Gestion du statut des offres
- Contrôle des permissions
- Interface responsive

## Profils utilisateurs

### École et gestionnaire

Ces deux profils disposent des mêmes permissions.
Ils peuvent gérer les entreprises et les offres,
consulter les statistiques et les comptes de démonstration.

### Étudiant

L'étudiant peut consulter, rechercher et filtrer les offres
ouvertes. Il ne peut pas modifier les données.

## Technologies utilisées

- HTML : structure des pages
- CSS : design et adaptation aux écrans
- JavaScript : interactions et communication avec l'API
- PHP : backend et gestion des sessions
- SQLite : stockage des données
- SQL : manipulation des données
- API REST : communication entre frontend et backend
- Git et GitHub : gestion des versions

## Installation et lancement

### Prérequis

- PHP 8.3 recommandé
- Extension PDO SQLite activée

### Avec MAMP

1. Sélectionner le dossier CampusConnect comme Document Root.
2. Démarrer le serveur Apache.
3. Accéder à http://localhost:8888.

La base de données est initialisée automatiquement
au premier lancement.

## Comptes de démonstration

| Profil | Adresse email |
|---|---|
| Étudiant | etudiant@campusconnect.test |
| École | ecole@campusconnect.test |
| Gestionnaire | gestionnaire@campusconnect.test |

Mot de passe commun : CampusDemo2026!

Ces comptes sont fictifs et réservés à la démonstration.
Aucune inscription publique n'est disponible.

## Structure du projet

| Fichier | Description |
|---|---|
| index.php | Interfaces et authentification |
| config.php | Connexion SQLite et fonctions communes |
| api.php | API REST et opérations CRUD |
| router.php | Routage des requêtes PHP |
| app.js | Interactions et appels à l'API |
| style.css | Design de l'application |
| schema.sql | Structure de la base de données |
| seed.sql | Données initiales |
| .htaccess | Configuration Apache |
| .gitignore | Exclusion des fichiers locaux |
| README.md | Documentation du projet |

## Base de données

La base de données contient trois tables :

- entreprises
- offres
- utilisateurs

Une entreprise peut proposer plusieurs offres.
Chaque offre appartient obligatoirement à une entreprise.

## Sécurité

- Hachage des mots de passe
- Requêtes SQL préparées
- Validation des données côté serveur
- Gestion des sessions
- Protection CSRF
- Vérification des permissions côté serveur

## Tests

Un tableau de recette de 32 scénarios permet de vérifier
les fonctionnalités, les validations et les permissions.

## Documentation

- Cahier des charges
- User Stories
- MCD et MLD
- Wireframes
- Tableau de recette

## Membres du groupe

- Tameur Louai
- Fairlyse Mbogo