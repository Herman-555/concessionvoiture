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
