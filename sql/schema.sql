-- Schéma SQLite complet de l'application Concession Voiture

CREATE TABLE IF NOT EXISTS roles (
    id  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE CHECK (nom IN ('directeur', 'gestionnaire', 'responsable financier', 'membre'))
);

CREATE TABLE IF NOT EXISTS users (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    nom       TEXT NOT NULL,
    email     TEXT NOT NULL UNIQUE,
    email_verified_at TEXT NULL,
    password  TEXT NOT NULL,
    telephone TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS user_preferences (
    user_id INTEGER PRIMARY KEY,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_roles (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE,
    role_id INTEGER NOT NULL DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_user_roles_role
    ON user_roles(role_id);

CREATE TABLE IF NOT EXISTS reinitialisations_mdp (
    token_hash TEXT PRIMARY KEY,
    user_id    INTEGER NOT NULL,
    expires_at INTEGER NOT NULL,
    used_at    INTEGER NULL,
    created_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_reinit_utilisateur
    ON reinitialisations_mdp(user_id);

CREATE TABLE IF NOT EXISTS sessions_utilisateur (
    token_hash TEXT PRIMARY KEY,
    user_id    INTEGER NOT NULL,
    expires_at INTEGER NOT NULL,
    revoked_at INTEGER NULL,
    created_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_sessions_utilisateur
    ON sessions_utilisateur(user_id);

CREATE TABLE IF NOT EXISTS tentatives_connexion (
    cle           TEXT PRIMARY KEY,
    nb_echecs     INTEGER NOT NULL DEFAULT 0,
    debut_fenetre INTEGER NOT NULL,
    bloque_jusqua INTEGER NULL
);

CREATE TABLE IF NOT EXISTS categorie (
    id  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS marque (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    nom           TEXT NOT NULL,
    pays_origine  TEXT NOT NULL,
    date_creation DATE NOT NULL
);

CREATE TABLE IF NOT EXISTS modele (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    nom          TEXT NOT NULL,
    annee_sortie INTEGER NOT NULL,
    marque_id    INTEGER NOT NULL,
    categorie_id INTEGER NOT NULL,
    FOREIGN KEY (marque_id) REFERENCES marque(id) ON DELETE RESTRICT,
    FOREIGN KEY (categorie_id) REFERENCES categorie(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS modele_specs_moteur (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    modele_id        INTEGER NOT NULL UNIQUE,
    carburant        TEXT NOT NULL,
    cylindree        REAL NOT NULL,
    puissance_ch     INTEGER NOT NULL,
    nombre_cylindres INTEGER NULL,
    transmission     TEXT NULL,
    FOREIGN KEY (modele_id) REFERENCES modele(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS voiture (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    modele_id   INTEGER NOT NULL,
    couleur     TEXT NOT NULL,
    prix        REAL NOT NULL,
    kilometrage INTEGER NOT NULL,
    etat        TEXT NOT NULL CHECK (etat IN ('neuf', 'occasion')),
    supprime_le TEXT NULL,
    FOREIGN KEY (modele_id) REFERENCES modele(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS stock (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    voiture_id INTEGER NOT NULL,
    variation  INTEGER NOT NULL CHECK (variation <> 0),
    motif      TEXT NOT NULL,
    user_id    INTEGER NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (voiture_id) REFERENCES voiture(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_stock_voiture_date
    ON stock(voiture_id, created_at DESC, id DESC);

CREATE VIEW IF NOT EXISTS stock_courant AS
    SELECT voiture_id, SUM(variation) AS quantite
    FROM stock
    GROUP BY voiture_id;

CREATE TABLE IF NOT EXISTS voiture_prix_historique (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    voiture_id INTEGER NOT NULL,
    prix       REAL NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (voiture_id) REFERENCES voiture(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_voiture_prix_historique_voiture
    ON voiture_prix_historique(voiture_id, created_at DESC);

CREATE TABLE IF NOT EXISTS journal_actions_voiture (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    voiture_id INTEGER NOT NULL,
    action     TEXT NOT NULL CHECK (action IN ('creation', 'modification', 'suppression_logique', 'restauration', 'suppression_definitive')),
    details    TEXT NOT NULL,
    user_id    INTEGER NULL,
    auteur     TEXT NULL,
    cree_le    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
create table if not exists commande(
    id integer primary key autoincrement,
    date_commande date not null,
    user_id integer not null,
    statut TEXT NOT NULL CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled')),
    date_limite DATETIME NULL,
    foreign key (user_id) references users(id) on delete restrict
); 
CREATE INDEX IF NOT EXISTS idx_commande_statut_echeance
    ON commande(statut, date_limite);
CREATE TABLE IF NOT EXISTS HistoriqueCommande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    statut_precedent TEXT NOT NULL CHECK (statut_precedent IN ('draft', 'validated', 'delivered', 'cancelled')),
    statut_nouveau TEXT NOT NULL CHECK (statut_nouveau IN ('draft', 'validated', 'delivered', 'cancelled')),
    user_id INTEGER NULL,
    created_at DATE NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commande(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Migration SQLite à exécuter une seule fois sur une base existante.
-- SQLite ne permet pas de modifier le type déclaré d'une colonne avec ALTER COLUMN;
-- les valeurs DATE existantes sont converties au format datetime ci-dessous.
ALTER TABLE HistoriqueCommande ADD COLUMN date_limite DATETIME NULL;
UPDATE HistoriqueCommande
SET created_at = datetime(created_at),
    date_limite = CASE statut_nouveau
        WHEN 'draft' THEN datetime(created_at, '+48 hours')
        WHEN 'validated' THEN datetime(created_at, '+7 days')
        WHEN 'delivered' THEN NULL
        WHEN 'cancelled' THEN NULL
    END;

CREATE INDEX IF NOT EXISTS idx_historique_commande_echeance
    ON HistoriqueCommande(commande_id, created_at DESC, id DESC, date_limite);

create table if not exists ligne_commande(
    id integer primary key autoincrement,
    commande_id integer not null,
    voiture_id integer not null,
    quantite integer not null,
    prix_unitaire real not null,
    foreign key (commande_id) references commande(id) on delete cascade,
    foreign key (voiture_id) references voiture(id) on delete restrict
);
CREATE INDEX IF NOT EXISTS idx_journal_actions_voiture
    ON journal_actions_voiture(voiture_id, cree_le DESC);

CREATE INDEX IF NOT EXISTS idx_journal_actions_cree_le
    ON journal_actions_voiture(cree_le DESC, id DESC);

create table type_action(
    id integer primary key,
    nom_action varchar(50)
);
create table AuditLog(
    id integer primary key autoincrement,
    description_log varchar(255),
    id_type_action integer not null,
    foreign key(id_type_action) references type_action(id) on delete restrict
);
alter table AuditLog add column id_user integer null;
alter table AuditLog add column created_at date;

-- Jetons de vérification d'inscription et de changement d'adresse e-mail.
CREATE TABLE IF NOT EXISTS email_verifications (
    token_hash TEXT PRIMARY KEY,
    user_id    INTEGER NOT NULL,
    email      TEXT NOT NULL UNIQUE,
    purpose    TEXT NOT NULL CHECK (purpose IN ('signup', 'email_change')),
    expires_at INTEGER NOT NULL,
    created_at INTEGER NOT NULL,
    UNIQUE (user_id, purpose),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_email_verifications_user
    ON email_verifications(user_id, purpose);

-- Mise en corbeille des membres et des commandes associées.
ALTER TABLE users ADD COLUMN supprime_le TEXT NULL;
ALTER TABLE commande ADD COLUMN supprime_le TEXT NULL;
ALTER TABLE commande ADD COLUMN supprime_avec_membre INTEGER NOT NULL DEFAULT 0 CHECK (supprime_avec_membre IN (0, 1));

-- Conserve l'historique après la suppression définitive d'un membre.
CREATE TABLE IF NOT EXISTS HistoriqueCommande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    statut_precedent TEXT NOT NULL CHECK (statut_precedent IN ('draft', 'validated', 'delivered', 'cancelled')),
    statut_nouveau TEXT NOT NULL CHECK (statut_nouveau IN ('draft', 'validated', 'delivered', 'cancelled')),
    user_id INTEGER NULL,
    created_at DATE NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commande(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE HistoriqueCommande_nouveau (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    statut_precedent TEXT NOT NULL CHECK (statut_precedent IN ('draft', 'validated', 'delivered', 'cancelled')),
    statut_nouveau TEXT NOT NULL CHECK (statut_nouveau IN ('draft', 'validated', 'delivered', 'cancelled')),
    user_id INTEGER NULL,
    created_at DATE NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commande(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
INSERT INTO HistoriqueCommande_nouveau (id, commande_id, statut_precedent, statut_nouveau, user_id, created_at)
SELECT id, commande_id, statut_precedent, statut_nouveau, user_id, created_at FROM HistoriqueCommande;
DROP TABLE HistoriqueCommande;
ALTER TABLE HistoriqueCommande_nouveau RENAME TO HistoriqueCommande;

