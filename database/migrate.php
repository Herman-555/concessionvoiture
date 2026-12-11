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

$fresh = in_array('--fresh', $argv ?? [], true);
$unlinked = true;
if ($fresh) {
    $dbPath = $config['database']['path'];
    $isAbsolute = str_starts_with($dbPath, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $dbPath) === 1;
    if ($dbPath !== ':memory:') {
        $resolvedPath = $isAbsolute ? $dbPath : PROJECT_ROOT . DIRECTORY_SEPARATOR . $dbPath;
        foreach ([$resolvedPath, $resolvedPath . '-wal', $resolvedPath . '-shm', $resolvedPath . '-journal'] as $artifact) {
            if (is_file($artifact) && !@unlink($artifact) && $artifact === $resolvedPath) {
                $unlinked = false;
            }
        }
    }
}

Flight::set('config', $config);
Flight::set('auth.config', $config['auth']);
$pdo = require PROJECT_ROOT . '/app/config/services.php';

if ($fresh && !$unlinked) {
    $pdo->exec('PRAGMA foreign_keys = OFF');
    $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $pdo->exec('DROP TABLE IF EXISTS "' . str_replace('"', '""', (string) $table) . '"');
    }
    $pdo->exec('PRAGMA foreign_keys = ON');
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS migrations_sql (' .
    'fichier TEXT PRIMARY KEY, applique_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)'
);

$files = [
    PROJECT_ROOT . '/sql/schema.sql',
    PROJECT_ROOT . '/sql/seed.sql',
];

foreach ($files as $file) {
    if (!is_file($file)) {
        throw new RuntimeException('Fichier SQL introuvable : ' . basename($file));
    }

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

$historiqueCommandeExiste = $pdo->query(
    "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'HistoriqueCommande'"
)->fetchColumn();
if ($historiqueCommandeExiste === false) {
    $pdo->exec(
        "CREATE TABLE HistoriqueCommande (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            commande_id INTEGER NOT NULL,
            statut_precedent TEXT NOT NULL CHECK (statut_precedent IN ('draft', 'validated', 'delivered', 'cancelled')),
            statut_nouveau TEXT NOT NULL CHECK (statut_nouveau IN ('draft', 'validated', 'delivered', 'cancelled')),
            user_id INTEGER NOT NULL,
            created_at DATE NOT NULL,
            FOREIGN KEY (commande_id) REFERENCES commande(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        )"
    );
    fwrite(STDOUT, "Table HistoriqueCommande créée.\n");
}

$auditColumns = $pdo->query('PRAGMA table_info(AuditLog)')->fetchAll(PDO::FETCH_COLUMN, 1);
if ($auditColumns !== [] && !in_array('created_at', $auditColumns, true)) {
    $pdo->exec('ALTER TABLE AuditLog ADD COLUMN created_at TEXT');
    $pdo->exec("UPDATE AuditLog SET created_at = CURRENT_TIMESTAMP WHERE created_at IS NULL OR created_at = ''");
    fwrite(STDOUT, "Colonne created_at ajoutée à AuditLog.\n");
}

fwrite(STDOUT, "Connexion à la base fonctionnelle; migrations à jour.\n");
