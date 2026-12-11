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
Flight::set('mail.config', $config['mail']);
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
$migrations = glob(PROJECT_ROOT . '/database/migrations/*.sql') ?: [];
sort($migrations, SORT_STRING);
$files = array_merge($files, $migrations);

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

$userColumns = $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
if ($userColumns !== [] && !in_array('email_verified_at', $userColumns, true)) {
    $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT NULL');
}

$backfillMarker = 'email_verification_existing_accounts';
$backfillCheck = $pdo->prepare('SELECT 1 FROM migrations_sql WHERE fichier = :fichier');
$backfillCheck->execute(['fichier' => $backfillMarker]);
if (!$backfillCheck->fetchColumn() && $userColumns !== []) {
    $pdo->exec('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE email_verified_at IS NULL');
    $pdo->prepare('INSERT INTO migrations_sql (fichier) VALUES (:fichier)')
        ->execute(['fichier' => $backfillMarker]);
}

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS email_verifications (
        token_hash TEXT PRIMARY KEY,
        user_id INTEGER NOT NULL,
        email TEXT NOT NULL UNIQUE,
        purpose TEXT NOT NULL CHECK (purpose IN ('signup', 'email_change')),
        expires_at INTEGER NOT NULL,
        created_at INTEGER NOT NULL,
        UNIQUE (user_id, purpose),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )"
);
$pdo->exec('CREATE INDEX IF NOT EXISTS idx_email_verifications_user ON email_verifications(user_id, purpose)');

$pdo->exec(
    "INSERT INTO type_action (nom_action)
     SELECT 'Restauration'
     WHERE NOT EXISTS (SELECT 1 FROM type_action WHERE nom_action = 'Restauration')"
);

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
