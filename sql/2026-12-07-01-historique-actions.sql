ALTER TABLE journal_actions_voiture ADD COLUMN user_id INTEGER NULL;
ALTER TABLE journal_actions_voiture ADD COLUMN auteur TEXT NULL;

CREATE INDEX IF NOT EXISTS idx_journal_actions_cree_le
    ON journal_actions_voiture(cree_le DESC, id DESC);
