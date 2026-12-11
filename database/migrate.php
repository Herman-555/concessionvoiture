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
// These migration effects are part of the current schema baseline for clean installs.
$migrationsDejaInclusesDansSchema = [
    '20261211_corbeille_membres_commandes.sql',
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

    $userColumnsForMigration = $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
    $orderColumnsForMigration = $pdo->query('PRAGMA table_info(commande)')->fetchAll(PDO::FETCH_COLUMN, 1);
    $historyColumnsForMigration = $pdo->query('PRAGMA table_info(HistoriqueCommande)')->fetchAll(PDO::FETCH_ASSOC);
    $historyUserIsNullable = false;
    foreach ($historyColumnsForMigration as $column) {
        if ($column['name'] === 'user_id') {
            $historyUserIsNullable = (int) $column['notnull'] === 0;
            break;
        }
    }
    $historyForeignKeysForMigration = $pdo->query('PRAGMA foreign_key_list(HistoriqueCommande)')->fetchAll(PDO::FETCH_ASSOC);
    $historyUserDeletesSetNull = false;
    foreach ($historyForeignKeysForMigration as $foreignKey) {
        if ($foreignKey['from'] === 'user_id' && strtoupper((string) $foreignKey['on_delete']) === 'SET NULL') {
            $historyUserDeletesSetNull = true;
            break;
        }
    }
    $corbeilleAlreadyInSchema = in_array('supprime_le', $userColumnsForMigration, true)
        && in_array('supprime_le', $orderColumnsForMigration, true)
        && in_array('supprime_avec_membre', $orderColumnsForMigration, true)
        && $historyUserIsNullable
        && $historyUserDeletesSetNull;

    if ($corbeilleAlreadyInSchema && in_array($filename, $migrationsDejaInclusesDansSchema, true)) {
        $pdo->prepare('INSERT INTO migrations_sql (fichier) VALUES (:fichier)')
            ->execute(['fichier' => $filename]);
        fwrite(STDOUT, "Migration ignorée : {$filename} est déjà incluse dans schema.sql.\n");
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

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS user_preferences (
        user_id INTEGER PRIMARY KEY,
        language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
        notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )"
);
$pdo->exec(
    "INSERT OR IGNORE INTO user_preferences (user_id, language, notifications_enabled)
     SELECT id, 'fr', 1 FROM users"
);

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
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            date_limite DATETIME NULL,
            FOREIGN KEY (commande_id) REFERENCES commande(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        )"
    );
    fwrite(STDOUT, "Table HistoriqueCommande créée.\n");
}

$colonnesHistoriqueCommande = $pdo->query('PRAGMA table_info(HistoriqueCommande)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('date_limite', $colonnesHistoriqueCommande, true)) {
    $pdo->exec('ALTER TABLE HistoriqueCommande ADD COLUMN date_limite DATETIME NULL');
    $pdo->exec(
        "UPDATE HistoriqueCommande
         SET created_at = datetime(created_at),
             date_limite = CASE statut_nouveau
                 WHEN 'draft' THEN datetime(created_at, '+48 hours')
                 WHEN 'validated' THEN datetime(created_at, '+7 days')
                 WHEN 'delivered' THEN NULL
                 WHEN 'cancelled' THEN NULL
             END"
    );
    fwrite(STDOUT, "Colonne date_limite ajoutée à HistoriqueCommande.\n");
}
$pdo->exec('UPDATE HistoriqueCommande SET created_at = datetime(created_at)');
$pdo->exec(
    'CREATE INDEX IF NOT EXISTS idx_historique_commande_echeance ' .
    'ON HistoriqueCommande(commande_id, created_at DESC, id DESC, date_limite)'
);

$colonnesCommande = $pdo->query('PRAGMA table_info(commande)')->fetchAll(PDO::FETCH_COLUMN, 1);
if ($colonnesCommande !== [] && !in_array('date_limite', $colonnesCommande, true)) {
    $pdo->exec('ALTER TABLE commande ADD COLUMN date_limite DATETIME NULL');
    $pdo->exec(
        "UPDATE commande
         SET date_limite = CASE statut
             WHEN 'draft' THEN datetime(COALESCE(
                 (SELECT h.created_at FROM HistoriqueCommande h
                  WHERE h.commande_id = commande.id AND h.statut_nouveau = 'draft'
                  ORDER BY h.created_at DESC, h.id DESC LIMIT 1), date_commande), '+48 hours')
             WHEN 'validated' THEN datetime(COALESCE(
                 (SELECT h.created_at FROM HistoriqueCommande h
                  WHERE h.commande_id = commande.id AND h.statut_nouveau = 'validated'
                  ORDER BY h.created_at DESC, h.id DESC LIMIT 1), date_commande), '+7 days')
             ELSE NULL
         END
         WHERE date_limite IS NULL"
    );
    fwrite(STDOUT, "Colonne date_limite ajoutée à commande.\n");
}
$pdo->exec('CREATE INDEX IF NOT EXISTS idx_commande_statut_echeance ON commande(statut, date_limite)');

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS stock (' .
    'id INTEGER PRIMARY KEY AUTOINCREMENT, ' .
    'voiture_id INTEGER NOT NULL, ' .
    'variation INTEGER NOT NULL CHECK (variation <> 0), ' .
    'motif TEXT NOT NULL, ' .
    'user_id INTEGER NULL, ' .
    'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ' .
    'FOREIGN KEY (voiture_id) REFERENCES voiture(id) ON DELETE CASCADE, ' .
    'FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL)'
);
$pdo->exec('CREATE INDEX IF NOT EXISTS idx_stock_voiture_date ON stock(voiture_id, created_at DESC, id DESC)');
$pdo->exec(
    'CREATE VIEW IF NOT EXISTS stock_courant AS ' .
    'SELECT voiture_id, SUM(variation) AS quantite FROM stock GROUP BY voiture_id'
);

$stockLedgerMigration = 'stock_ledger_initial_v1';
$checkStockLedgerMigration = $pdo->prepare('SELECT 1 FROM migrations_sql WHERE fichier = :fichier');
$checkStockLedgerMigration->execute(['fichier' => $stockLedgerMigration]);
if (!$checkStockLedgerMigration->fetchColumn()) {
    $pdo->beginTransaction();
    try {
        $colonnesVoiture = $pdo->query('PRAGMA table_info(voiture)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (in_array('stock', $colonnesVoiture, true)) {
            $pdo->exec(
                "INSERT INTO stock (voiture_id, variation, motif, created_at)
                 SELECT v.id, v.stock, 'Stock initial importé', CURRENT_TIMESTAMP
                 FROM voiture v
                 WHERE v.stock <> 0
                   AND NOT EXISTS (SELECT 1 FROM stock s WHERE s.voiture_id = v.id)"
            );
        }

        $pdo->exec(
            "INSERT INTO stock (voiture_id, variation, motif, created_at)
             SELECT lc.voiture_id, -SUM(lc.quantite), 'Réservation des commandes existantes', CURRENT_TIMESTAMP
             FROM ligne_commande lc
             JOIN commande c ON c.id = lc.commande_id
             WHERE c.statut IN ('validated', 'delivered')
             GROUP BY lc.voiture_id
             HAVING SUM(lc.quantite) > 0"
        );

        if (in_array('stock', $colonnesVoiture, true)
            && version_compare((string) $pdo->query('SELECT sqlite_version()')->fetchColumn(), '3.35.0', '>=')) {
            $pdo->exec('ALTER TABLE voiture DROP COLUMN stock');
        }

        $pdo->prepare('INSERT INTO migrations_sql (fichier) VALUES (:fichier)')
            ->execute(['fichier' => $stockLedgerMigration]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

$auditColumns = $pdo->query('PRAGMA table_info(AuditLog)')->fetchAll(PDO::FETCH_COLUMN, 1);
if ($auditColumns !== [] && !in_array('created_at', $auditColumns, true)) {
    $pdo->exec('ALTER TABLE AuditLog ADD COLUMN created_at TEXT');
    $pdo->exec("UPDATE AuditLog SET created_at = CURRENT_TIMESTAMP WHERE created_at IS NULL OR created_at = ''");
    fwrite(STDOUT, "Colonne created_at ajoutée à AuditLog.\n");
}

fwrite(STDOUT, "Connexion à la base fonctionnelle; migrations à jour.\n");
