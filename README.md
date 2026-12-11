# Concession Voiture

Application PHP FlightPHP 3 avec base SQLite (`var/concession_voiture.db`).

## Prérequis

- PHP 8.1+ avec les extensions `PDO` et `pdo_sqlite`
- Composer 2

## Installation

1. Installer les dépendances :

```sh
composer install
```

2. Créer le fichier `.env` à partir de `.env.example` (s’il n’existe pas encore) et définir `JWT_SECRET` (au moins 32 caractères) :

```sh
cp .env.example .env
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

> Sous Windows PowerShell : `Copy-Item .env.example .env`

## Base de données SQLite

Initialiser la base à partir de `sql/schema.sql` et `sql/seed.sql` :

```sh
php database/migrate.php
```

Pour recréer complètement la base depuis zéro :

```sh
php database/migrate.php --fresh
```

## Démarrage

Lancer le serveur de développement :

```sh
php -S 127.0.0.1:8000 -t public public/router.php
```

Ouvrir ensuite `http://127.0.0.1:8000`.

### Comptes de test (`sql/seed.sql`)

Tous les comptes de démonstration utilisent le mot de passe `password123`.

| Rôle | Adresse e-mail |
|---|---|
| Directeur | `directeur@concession.com` |
| Gestionnaire | `gestionnaire@concession.com` |
| Responsable financier | `financier@concession.com` |
| Client de démonstration 1 | `membre@concession.com` |
| Client de démonstration 2 | `aina@concession.com` |
| Client de démonstration 3 | `mamy@concession.com` |
| Client de démonstration 4 | `lova@concession.com` |
| Client de démonstration 5 | `hery@concession.com` |
| Client de démonstration 6 | `soa@concession.com` |
| Client de démonstration 7 | `tiana@concession.com` |
| Client de démonstration 8 | `fara@concession.com` |

Le seed ajoute 7 clients, 30 voitures réparties sur 15 marques (dont 13 nouvelles), et 20 commandes avec leurs lignes et leurs historiques de statut. Les commandes couvrent le mois courant et incluent des commandes en brouillon échues, validées, livrées et annulées pour alimenter les listes, alertes et graphiques.


### Fonctions non terminees

```php
    function sendEmailToVerifyPassword ();
```
