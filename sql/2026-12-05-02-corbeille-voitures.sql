ALTER TABLE voiture
ADD COLUMN supprime_le TEXT NULL;

CREATE TABLE IF NOT EXISTS journal_actions_voiture (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    voiture_id INTEGER NOT NULL,
    action TEXT NOT NULL,
    details TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_journal_actions_voiture
ON journal_actions_voiture(voiture_id, cree_le DESC);
