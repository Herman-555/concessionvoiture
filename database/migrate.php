<?php
declare(strict_types=1);

define('PROJECT_ROOT', dirname(__DIR__));
require PROJECT_ROOT . '/vendor/autoload.php';
require PROJECT_ROOT . '/app/config/env.php';

$config = require PROJECT_ROOT . '/app/config/app.php';
if ($config['database']['driver'] !== 'sqlite') {
    fwrite(STDERR, "Les scripts SQL de ce projet ciblent SQLite.\n");
    exit(1);
}

Flight::set('config', $config);
Flight::set('auth.config', $config['auth']);
$pdo = require PROJECT_ROOT . '/app/config/services.php';

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS migrations_sql (' .
    'fichier TEXT PRIMARY KEY, applique_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)'
);

$files = glob(PROJECT_ROOT . '/sql/*.sql') ?: [];
sort($files, SORT_STRING);

foreach ($files as $file) {
    $filename = basename($file);
    $check = $pdo->prepare('SELECT 1 FROM migrations_sql WHERE fichier = :fichier');
    $check->execute(['fichier' => $filename]);
    if ($check->fetchColumn()) {
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException("Lecture impossible : {$filename}");
    }

    $pdo->beginTransaction();
    try {
        $pdo->exec($sql);
        $pdo->prepare('INSERT INTO migrations_sql (fichier) VALUES (:fichier)')
            ->execute(['fichier' => $filename]);
        $pdo->commit();
        fwrite(STDOUT, "Migration appliquée : {$filename}\n");
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

fwrite(STDOUT, "Connexion à la base fonctionnelle; migrations à jour.\n");
