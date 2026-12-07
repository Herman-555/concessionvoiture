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
 CREATE TABLE marque(
    id integer primary key autoincrement,
    nom text not null,
    pays_origine text not null,
    date_creation date not null
 );
create table modele(
    id integer primary key autoincrement,
    nom text not null,
    annee_sortie integer not null,
    marque_id integer not null,
    categorie_id integer not null,
    foreign key (marque_id) references marque(id),
    foreign key (categorie_id) references categorie(id)
);
create table voiture(
    id integer primary key autoincrement,
    modele_id integer not null,
    couleur text not null,
    prix real not null,
    stock integer not null,
    kilometrage integer not null,
    etat text not null check (etat in ('neuf','occasion')),
    foreign key (modele_id) references modele(id)
);
create table categorie(
    id integer primary key autoincrement,
    nom text not null
);

CREATE TABLE IF NOT EXISTS voiture_prix_historique (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    voiture_id INTEGER NOT NULL,
    prix REAL NOT NULL,
    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (voiture_id) REFERENCES voiture(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_voiture_prix_historique_voiture
    ON voiture_prix_historique(voiture_id, created_at DESC);

CREATE TABLE IF NOT EXISTS modele_specs_moteur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    modele_id INTEGER NOT NULL UNIQUE,
    carburant TEXT NOT NULL,
    cylindree REAL NOT NULL,
    puissance_ch INTEGER NOT NULL,
    nombre_cylindres INTEGER NULL,
    transmission TEXT NULL,
    FOREIGN KEY (modele_id) REFERENCES modele(id) ON DELETE CASCADE
);
insert into categorie (nom) values ('berline');
insert into marque (nom, pays_origine, date_creation) values ('Toyota', 'Japon', '1937-08-28');
insert into marque (nom, pays_origine, date_creation) values ('Ford', 'États-Unis', '1903-06-16');
insert into modele (nom, annee_sortie, marque_id, categorie_id) values ('Camry', 1982, 1, 1);
insert into voiture (modele_id, couleur, prix, stock, kilometrage, etat) values (1, 'Noir', 25000.00, 10, 0, 'neuf');

insert into modele_specs_moteur (modele_id, carburant, cylindree, puissance_ch, nombre_cylindres, transmission) values (1, 'Essence', 2.5, 203, 4, 'Automatique');
insert into voiture_prix_historique(voiture_id, prix) values (1, 25000.00);
insert into voiture_prix_historique(voiture_id, prix, created_at) values (1, 24000.00, datetime('now', '-1 month'));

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
