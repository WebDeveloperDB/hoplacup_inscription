# Hoplacup Inscription

Système de gestion d'inscription et d'affichage pour le tournoi de water-polo Hoplacup, basé sur WordPress.

## Description

Application WordPress pour la gestion complète du tournoi Hoplacup :
- Gestion des inscriptions d'équipes
- Affichage des matchs et calendrier
- Système de poules et playoffs
- Écrans d'affichage en direct
- Interface multilingue (FR/EN/DE)

## Architecture du projet

### Structure générale
```
hoplacup_inscription/
├── hoplacup/                          # Installation WordPress
│   ├── wp-content/
│   │   ├── plugins/
│   │   │   ├── hoplacup_inscription/  # Plugin principal (développement actif)
│   │   │   │   ├── admin/             # BACK-END
│   │   │   │   │   ├── controller.php
│   │   │   │   │   ├── ajax-handlers.php
│   │   │   │   │   ├── dashboard.php
│   │   │   │   │   ├── init-tables.php
│   │   │   │   │   ├── admin_views.php
│   │   │   │   │   └── views/
│   │   │   │   │       └── exemple/
│   │   │   │   │           ├── controller.php
│   │   │   │   │           ├── model.php
│   │   │   │   │           ├── html.php
│   │   │   │   │           └── styles.css
│   │   │   │   ├── front/             # FRONT-END
│   │   │   │   │   ├── router-front.php
│   │   │   │   │   ├── view_builder.php
│   │   │   │   │   ├── template-parts/
│   │   │   │   │   │   ├── header.php
│   │   │   │   │   │   ├── footer.php
│   │   │   │   │   │   ├── html.php
│   │   │   │   │   │   └── global.css
│   │   │   │   │   └── views/
│   │   │   │   │       └── home/
│   │   │   │   │           ├── index.php
│   │   │   │   │           ├── model.php
│   │   │   │   │           ├── template.php
│   │   │   │   │           └── styles.css
│   │   │   │   └── hoplacup_inscription.php
│   │   │   │
│   │   │   ├── hoplacup/              # Ancienne version (production)
│   │   │   └── hoplacup_v2/           # Version intermédiaire
│   │   │
│   │   └── themes/
│   │
│   ├── wp-admin/
│   ├── wp-includes/
│   └── wp-config.php
│
├── mysql/
│   └── init.sql
├── docker-compose.yml
├── php.ini
├── .gitignore
└── README.md
```

## Organisation du code

### BACK-END (Administration)
Gestion des données, CRUD, administration

**Emplacement :** `hoplacup/wp-content/plugins/hoplacup_inscription/admin/`

- **controller.php** : Contrôleur principal
- **ajax-handlers.php** : Gestion des requêtes AJAX
- **init-tables.php** : Initialisation de la base de données
- **dashboard.php** : Page d'accueil admin
- **admin_views.php** : Rendu des vues admin
- **views/** : Vues d'administration
  - Chaque module contient :
    - `controller.php` : Logique du module
    - `model.php` : Requêtes base de données
    - `html.php` : Template HTML
    - `styles.css` : Styles spécifiques

### FRONT-END (Interface publique)
Affichage public, pages visiteurs, écrans live

**Emplacement :** `hoplacup/wp-content/plugins/hoplacup_inscription/front/`

- **router-front.php** : Routeur des pages publiques
- **view_builder.php** : Constructeur de vues
- **template-parts/** : Composants réutilisables
  - `header.php`
  - `footer.php`
  - `html.php`
  - `global.css`
- **views/** : Pages publiques
  - Chaque page contient :
    - `index.php` : Point d'entrée
    - `model.php` : Logique métier
    - `template.php` : HTML
    - `styles.css` : CSS spécifique

## Installation

### Prérequis
- Docker
- Docker Compose

### Démarrage
```bash
git clone https://git.uha4point0.fr/UHA40/hoplacup_projets/hoplacup_inscription.git
cd hoplacup_inscription
docker-compose up -d
```

### Accès
- Front-end : http://localhost:8000
- Admin WordPress : http://localhost:8000/wp-admin

## Technologies

- CMS : WordPress 6.x
- Langage : PHP 8.x
- Base de données : MySQL 8.x
- Conteneurisation : Docker
- Front-end : HTML, CSS, JavaScript
- Architecture : Plugin WordPress custom MVC

## Convention de code

### Structure d'un module admin
```
nom-module/
├── controller.php    # Logique et traitement
├── model.php         # Requêtes DB
├── html.php          # Template HTML
└── styles.css        # Styles spécifiques
```

### Structure d'une vue front
```
nom-vue/
├── index.php         # Point d'entrée
├── model.php         # Logique métier
├── template.php      # HTML
└── styles.css        # Styles
```

## Workflow de développement

1. Front-end : Modifier les fichiers dans `front/views/` et `front/template-parts/`
2. Back-end : Modifier les fichiers dans `admin/` et `admin/views/`
3. Styles : Éditer `global.css` ou les `styles.css` de chaque vue
4. Base de données : Modifier `admin/init-tables.php`

## Équipe

Projet développé par UHA 4.0 pour le tournoi Hoplacup

## Contact

contact@uha4point0.fr

## Licence

Propriétaire - UHA 4.0
