# Projet QCM — évaluation de niveau de langue

Application web de QCM de niveau de langue, réalisée dans le cadre d’un stage en entreprise de formation (BTS SIO). Elle permet de gérer des tests et des questions, puis de faire passer un quiz et d’exploiter les résultats.

## Fonctionnalités

- Quatre formats de question : QCM simple (`QCM_SIMPLE`), choix multiples (`QCM_MULTIPLE`), question avec image (`QCM_IMAGE`) et question audio (`QCM_AUDIO`).
- Interface d’administration : gestion des tests/dossiers, questions et résultats, statistiques et classement.
- Téléversement de médias image, audio et vidéo.
- Quiz chronométré (30 minutes) avec contrôle audio avant le démarrage.
- Classement des résultats par score décroissant, puis par temps croissant.
- Questions de démonstration conservées dans `question.json`.

## Technologies

PHP avec PDO, MySQL, API JSON, JavaScript, HTML/CSS et Tailwind CSS (chargé via CDN).

## Installation locale

Prérequis : serveur PHP avec PDO MySQL activé, MySQL/MariaDB et un serveur web (par exemple WAMP, XAMPP ou Apache).

1. Copier le projet dans le répertoire servi par votre serveur web et créer une base de données MySQL nommée `qcm_db` (encodage `utf8mb4`).
2. Copier `src/config.example.php` vers `src/config.php`, puis renseigner l’hôte, la base, l’utilisateur et le mot de passe correspondant à votre environnement. Une configuration de démonstration est également fournie dans `src/config.php`.
3. Depuis le navigateur ou la ligne de commande avec PHP, exécuter dans cet ordre les scripts de migration : `migrate.php`, `migrate_admin.php`, puis `migrate_m2m.php`. **Attention :** `migrate.php` recrée les tables de questions et d’options ; ne pas le lancer sur une base contenant des données à conserver.
4. Ouvrir `public/quiz.html` pour le quiz ou `public/admin/admin.php` pour l’administration. Selon la configuration du serveur, ajuster les chemins d’accès à la racine du projet.
5. Le compte d’administration de démonstration créé par `migrate_admin.php` est `admin@exemple.com` avec le mot de passe `exemple123`. Changez immédiatement ces identifiants avant toute utilisation réelle et ne laissez pas les scripts de migration accessibles en production.

Les dossiers `images/`, `audio/` et `videos/` sont prévus pour les médias téléversés. Les fichiers médias ne sont pas inclus dans cette publication : ajouter ou téléverser vos propres ressources si les questions en référencent.

## Structure du projet

- `api/` : endpoints JSON pour les questions, tests et résultats.
- `public/quiz.html` : interface de passage du quiz.
- `public/admin/` : administration, édition des questions, téléversement et tableaux de bord.
- `src/DB.php`, `src/QuestionModel.php` : accès PDO et logique des données.
- `src/config.example.php` : modèle de configuration locale ; `src/config.php` est ignoré par Git.
- `question.json` : données de questions utilisées par la migration initiale.
- `migrate*.php` : scripts de création et d’évolution du schéma.
- `images/`, `audio/`, `videos/` : emplacements des fichiers médias, ignorés par Git (sauf `.gitkeep`).

## Améliorations possibles

Le projet est fourni comme showcase et conserve sa logique actuelle. Avant un déploiement réel, envisager notamment :

- recalculer et valider les scores côté serveur ;
- ne pas exposer les réponses correctes dans les données de l’API ;
- renforcer l’échappement et la protection contre les XSS ;
- ajouter une protection CSRF aux actions sensibles ;
- retirer ou protéger les scripts de migration après installation.

Ces points sont des pistes d’amélioration, pas des corrections appliquées dans cette version.
