CREATE TABLE IF NOT EXISTS users (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    nom      TEXT NOT NULL,
    email    TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    role     TEXT NOT NULL DEFAULT 'client' CHECK (role IN ('admin','client')),
    telephone TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS auth_email_verification_tokens (
    user_id INTEGER PRIMARY KEY,
    token_hash TEXT NOT NULL,
    expires_at INTEGER NOT NULL,
    verified_at INTEGER NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS auth_password_reset_tokens (
    token_hash TEXT PRIMARY KEY,
    user_id INTEGER NOT NULL,
    expires_at INTEGER NOT NULL,
    used_at INTEGER NULL,
    created_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_password_reset_user
    ON auth_password_reset_tokens(user_id);

CREATE TABLE IF NOT EXISTS auth_sessions (
    token_hash TEXT PRIMARY KEY,
    user_id INTEGER NOT NULL,
    expires_at INTEGER NOT NULL,
    revoked_at INTEGER NULL,
    created_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_auth_sessions_user
    ON auth_sessions(user_id);

CREATE TABLE IF NOT EXISTS auth_login_attempts (
    scope TEXT NOT NULL,
    key_hash TEXT NOT NULL,
    failed_attempts INTEGER NOT NULL DEFAULT 0,
    window_started_at INTEGER NOT NULL,
    locked_until INTEGER NULL,
    PRIMARY KEY (scope, key_hash)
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
