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
$pdo = require PROJECT_ROOT . '/app/config/services.php';
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (' .
    'filename TEXT PRIMARY KEY, applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)'
);

$files = glob(PROJECT_ROOT . '/sql/*.sql') ?: [];
sort($files, SORT_STRING);

foreach ($files as $file) {
    $filename = basename($file);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}-\d{2}-.+\.sql$/', $filename)) {
        fwrite(STDERR, "Nom de migration invalide : {$filename}\n");
        exit(1);
    }

    $check = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE filename = :filename');
    $check->execute(['filename' => $filename]);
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
        $record = $pdo->prepare('INSERT INTO schema_migrations (filename) VALUES (:filename)');
        $record->execute(['filename' => $filename]);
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
