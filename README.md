# Library — squelette FlightPHP

Application PHP FlightPHP 3 organisée selon MVC. Seul `public/` est exposé par le serveur web. Les routes délèguent le traitement aux contrôleurs, qui retournent du JSON ou rendent une vue. La base SQLite locale est vide de schéma et stockée dans `var/`.

## Installation et démarrage

Prérequis : PHP 8.1+, Composer 2 et les extensions `PDO` et `pdo_sqlite` (ou `pdo_mysql` pour MySQL).

```sh
composer install
```

La configuration locale existe dans `.env` (copiez `.env.example` si besoin). Lancez le serveur de développement :

```sh
php -S 127.0.0.1:8000 -t public public/router.php
```

`public/router.php` est le routeur du serveur PHP intégré; l'entrée HTTP de Flight reste `public/index.php`. Sous Apache, configurez le `DocumentRoot` vers `public/`, activez `mod_rewrite` et autorisez `.htaccess`. Ne rendez pas la racine du dépôt accessible comme dossier public.

## Architecture MVC et routage

Les routes se trouvent dans `app/config/routes.php`. Elles associent une méthode HTTP et une URL à une méthode de contrôleur. Flight instancie le contrôleur et lui injecte son moteur `flight\Engine`.

```php
use App\Controller\HelloController;

Flight::route('GET /hello/@name', [HelloController::class, 'show']);
```

La route `/hello/@name` appelle `HelloController::show($name)`. Le contrôleur prépare la réponse en rendant la vue :

```php
final class HelloController
{
    public function __construct(private Engine $app) {}

    public function show(string $name): void
    {
        $this->app->render('hello', ['name' => $name]);
    }
}
```

Flight cherche `hello` dans `app/views/`; la vue échappe le nom avant de l'insérer dans le HTML. `GET /hello/Ada` retourne donc une page HTML, pas du JSON.

`GET /` appelle `HomeController::index()`, qui construit et renvoie le JSON d'accueil. Les autres exemples suivent la même convention : `/health/db` appelle `HealthController::database()`, et les exemples GET/POST appellent `ExampleController`.

Pour ajouter une route, créez ou réutilisez un contrôleur sous `app/Controller/`, puis enregistrez sa méthode dans `app/config/routes.php` :

```php
Flight::route('GET /books', [BookController::class, 'index']);
Flight::route('POST /books', [BookController::class, 'store']);
Flight::route('GET /books/@id', [BookController::class, 'show']);
```

Les préfixes `GET`, `POST`, `PUT` et `DELETE` limitent une route à la méthode HTTP indiquée. Sans préfixe, Flight accepte toutes les méthodes. Les paramètres `@id` sont transmis au contrôleur dans l'ordre de la route.

Dans le contrôleur, les paramètres query se lisent avec `$this->app->request()->query`; les champs POST ou JSON avec `$this->app->request()->data`. Validez les valeurs avant de les utiliser.

Pour rediriger depuis une méthode de contrôleur :

```php
$this->app->redirect('/books');
return;
```

Le statut par défaut est 303. Un autre statut peut être donné, par exemple `$this->app->redirect('/nouvelle-url', 301)`.

## Configuration et base de données

`app/config/env.php` charge `.env` sans dépendance externe. Les variables déjà fournies par le système ont priorité. `.env` n'est pas versionné.

Configuration SQLite par défaut :

```dotenv
DB_DRIVER=sqlite
DB_PATH=var/library.db
```

Les chemins relatifs partent de la racine du projet. `var/` contient la base et les journaux; tout son contenu est ignoré par Git.

Pour MySQL, configurez `.env` :

```dotenv
DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=library
DB_USER=root
DB_PASSWORD=mot-de-passe-local
```

La base MySQL doit déjà exister. Réglez `APP_DEBUG=false` en production. Le PDO configuré dans `app/config/services.php` est accessible depuis les contrôleurs avec `$this->app->get('db')`; utilisez des requêtes préparées pour les données utilisateur.

`var/library.db` est fourni vide. Aucune table n'est créée automatiquement. `database/migrate.php` vérifie seulement la connexion :

```sh
php database/migrate.php
```

Les futurs scripts de schéma pourront être ajoutés dans `database/` sous la forme `schema.*.sql`.

## Répertoires

```text
public/                 Seul dossier exposé
app/config/             Bootstrap, env, services, erreurs, routes
app/Controller/         Contrôleurs MVC
app/Middleware/         Middleware
app/Service/            Services applicatifs
app/Repository/         Accès aux données
app/Dto/                Objets de transfert
app/Exception/          Exceptions métier
app/views/              Vues PHP
database/               Migrations et futurs schémas SQL
var/                    SQLite et journaux locaux, hors Git
tests/                  Tests
```
