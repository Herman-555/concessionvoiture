# Library — FlightPHP

Squelette MVC FlightPHP 3. Seul `public/` est servi par le serveur web. Les routes appellent des méthodes de contrôleurs, qui produisent du JSON ou rendent une vue.

## Démarrage

Prérequis : PHP 8.1+, Composer 2, `PDO` et `pdo_sqlite`.

```sh
composer install
php database/migrate.php
php -S 127.0.0.1:8000 -t public public/router.php
```

Copiez `.env.example` en `.env`, puis créez un secret JWT aléatoire de 32 octets minimum :

```sh
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Collez le résultat dans `JWT_SECRET` du `.env`. Les fichiers `.env`, `var/` et `vendor/` sont exclus de Git. Pour Apache, le `DocumentRoot` doit pointer vers `public/`.

## Authentification — besoin 1/10

Pages : `/signup`, `/login`, `/forgot-password`, `/reset-password`, `/verify-email` et `/account`. Créez un compte, vérifiez l’adresse e-mail, puis connectez-vous. Les formulaires utilisent `public/assets/auth.js` pour envoyer les données en AJAX et afficher les erreurs près des champs. Ils utilisent uniquement une mise en page centrée minimale, fond blanc, texte noir et Arial.

En développement, les liens de vérification et de réinitialisation sont inscrits dans `var/mail.log` pour pouvoir les ouvrir localement. En production, le service utilise PHP `mail()` : configurez l’envoi du courrier sur le serveur et `MAIL_FROM`. Une demande de mot de passe oublié renvoie le même message que l’adresse existe ou non.

La table `users` est créée par `sql/2026-12-05-01-authentification.sql` avec les champs du besoin. Le même script ajoute les tables techniques pour vérifier les e-mails, réinitialiser les mots de passe, révoquer des JWT et limiter les tentatives. `php database/migrate.php` applique une seule fois les migrations `YYYY-MM-DD-rang-description.sql` du dossier `sql/`.

### Hachage des mots de passe

Le hachage est exécuté dans `app/Controller/AuthController.php`, par `password_hash()` lors de l’inscription et du changement de mot de passe. Le code privilégie **Argon2id** (`PASSWORD_ARGON2ID`, mémoire 64 MiB, 3 itérations) quand PHP le prend en charge; sinon il utilise `PASSWORD_DEFAULT`. La connexion compare avec `password_verify()`, jamais avec le mot de passe en clair. PHP génère et stocke automatiquement le sel dans la chaîne de hachage de la colonne `users.password`.

### Limite des tentatives

`AuthController` compte les échecs par adresse e-mail et par IP, en enregistrant uniquement une empreinte HMAC des clés dans `auth_login_attempts`. À la cinquième tentative dans une fenêtre de 15 minutes, les essais correspondants sont bloqués 15 minutes. Les demandes de réinitialisation et les essais de jeton invalide sont également limités. En production derrière un proxy, gardez `REMOTE_ADDR` fiable; ne faites pas confiance à un en-tête IP transféré par le client.

### JWT et session

`app/Service/JwtService.php` émet et vérifie les JWT **HS256**. `app/Middleware/AuthMiddleware.php` extrait le jeton (cookie `library_auth` ou en-tête `Authorization: Bearer`) et vérifie la session en base et les rôles. `JWT_SECRET` est lu depuis `.env`/l’environnement et n’est pas codé dans les sources. Le jeton contient notamment `iss`, `sub`, `iat`, `exp` et `jti`; `JWT_TTL_SECONDS` vaut **1800 secondes (30 minutes)** par défaut. Le navigateur le reçoit dans le cookie `library_auth` (HttpOnly, SameSite=Strict, Secure hors développement), pas dans `localStorage`.

Le serveur conserve l’empreinte SHA-256 du JWT dans `auth_sessions`. Chaque vérification de session contrôle signature, expiration, utilisateur et révocation en base. La déconnexion révoque le jeton; une réinitialisation du mot de passe révoque toutes les sessions de l’utilisateur. Les liens d’e-mail utilisent des jetons aléatoires à usage unique, stockés hachés : vérification d’adresse 24 h, réinitialisation 20 min.

## MVC et routes

Les routes sont définies dans `app/config/routes.php` sous la forme `[Controller::class, 'method']`. Par exemple `GET /hello/@name` appelle `HelloController::show($name)`, qui rend `app/views/hello.php`; `GET /` appelle `HomeController::index()` et renvoie du JSON. Les paramètres GET sont dans `$this->app->request()->query`, les données POST/JSON dans `$this->app->request()->data`. Pour ajouter une route :

```php
Flight::route('GET /books', [BookController::class, 'index']);
Flight::route('POST /books', [BookController::class, 'store']);
```

Flight injecte `flight\Engine` au constructeur du contrôleur. Une redirection depuis une méthode se fait avec `$this->app->redirect('/books'); return;` (statut 303 par défaut).

## Configuration et dossiers

SQLite utilise `var/library.db`; aucun utilisateur n’est créé automatiquement. Le PDO est accessible par `$this->app->get('db')`. Les scripts SQL de ce premier besoin ciblent SQLite.

```text
public/                 Seul dossier exposé, assets et entrée HTTP
app/config/             Bootstrap, environnement, services, erreurs, routes
app/Controller/         Contrôleurs MVC dont AuthController
app/Middleware/         AuthMiddleware (vérification JWT/session et rôles)
app/Service/            Services JWT et e-mail
app/views/              Pages d’authentification et vues
sql/                    Migrations SQL datées
database/migrate.php    Application des migrations
var/                    Base, journaux et liens locaux, hors Git
tests/                  Tests (php tests/auth_test.php)
```
