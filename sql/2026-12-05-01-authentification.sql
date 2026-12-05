CREATE TABLE IF NOT EXISTS roles (
    id  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE CHECK (nom IN ('directeur', 'gestionnaire', 'responsable financier', 'membre'))
);

CREATE TABLE IF NOT EXISTS users (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    nom       TEXT NOT NULL,
    email     TEXT NOT NULL UNIQUE,
    password  TEXT NOT NULL,
    telephone TEXT NOT NULL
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

-- Rôles disponibles (id = 1 : membre par défaut)
INSERT OR IGNORE INTO roles (id, nom) VALUES
    (1, 'membre'),
    (2, 'directeur'),
    (3, 'gestionnaire'),
    (4, 'responsable financier');

-- 4 données de test (mot de passe : password123)
INSERT OR IGNORE INTO users (nom, email, password, telephone) VALUES
    ('Directeur Test', 'directeur@concession.com', '$2y$10$EoEEPqIXds4QGH1EAsll0eLy6pdKKzg0J37VzD4GF47yFOvjy7kw2', '0340000001'),
    ('Gestionnaire Test', 'gestionnaire@concession.com', '$2y$10$5bnRzQ25DJ9nqxLMCwCg0em5tgB6FWL7cvYuNUDOeYqBA4DdLxo3W', '0340000002'),
    ('Responsable Financier Test', 'financier@concession.com', '$2y$10$ky0rRItJah3RsKxVE6atSO.rVM9NdKEH7L3IeFIpgDdFEJKIkZf4S', '0340000003'),
    ('Membre Test', 'membre@concession.com', '$2y$10$QjbmzYwTrsse9Tu8c.9t0..1W2.7Xd8m17SBl4eg.eYCdg6I.Hi4G', '0340000004');

INSERT OR IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r ON r.nom = 'directeur' WHERE u.email = 'directeur@concession.com';

INSERT OR IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r ON r.nom = 'gestionnaire' WHERE u.email = 'gestionnaire@concession.com';

INSERT OR IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r ON r.nom = 'responsable financier' WHERE u.email = 'financier@concession.com';

INSERT OR IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r ON r.nom = 'membre' WHERE u.email = 'membre@concession.com';
