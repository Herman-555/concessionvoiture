-- Données initiales (seed) de l'application Concession Voiture

-- Rôles disponibles (id = 1 : membre par défaut)
INSERT OR IGNORE INTO roles (id, nom) VALUES
    (1, 'membre'),
    (2, 'directeur'),
    (3, 'gestionnaire'),
    (4, 'responsable financier');

-- 4 comptes de test (mot de passe : password123)
INSERT OR IGNORE INTO users (id, nom, email, email_verified_at, password, telephone) VALUES
    (1, 'Directeur Test', 'directeur@concession.com', CURRENT_TIMESTAMP, '$2y$10$EoEEPqIXds4QGH1EAsll0eLy6pdKKzg0J37VzD4GF47yFOvjy7kw2', '0340000001'),
    (2, 'Gestionnaire Test', 'gestionnaire@concession.com', CURRENT_TIMESTAMP, '$2y$10$5bnRzQ25DJ9nqxLMCwCg0em5tgB6FWL7cvYuNUDOeYqBA4DdLxo3W', '0340000002'),
    (3, 'Responsable Financier Test', 'financier@concession.com', CURRENT_TIMESTAMP, '$2y$10$ky0rRItJah3RsKxVE6atSO.rVM9NdKEH7L3IeFIpgDdFEJKIkZf4S', '0340000003'),
    (4, 'Membre Test', 'membre@concession.com', CURRENT_TIMESTAMP, '$2y$10$QjbmzYwTrsse9Tu8c.9t0..1W2.7Xd8m17SBl4eg.eYCdg6I.Hi4G', '0340000004');

INSERT OR IGNORE INTO user_roles (user_id, role_id) VALUES
    (1, 2),
    (2, 3),
    (3, 4),
    (4, 1);

-- Données métier de démonstration
INSERT OR IGNORE INTO categorie (id, nom) VALUES
    (1, 'berline'),
    (2, 'SUV'),
    (3, 'citadine');

INSERT OR IGNORE INTO marque (id, nom, pays_origine, date_creation) VALUES
    (1, 'Toyota', 'Japon', '1937-08-28'),
    (2, 'Ford', 'États-Unis', '1903-06-16');

INSERT OR IGNORE INTO modele (id, nom, annee_sortie, marque_id, categorie_id) VALUES
    (1, 'Camry', 1982, 1, 1);

INSERT OR IGNORE INTO modele_specs_moteur (id, modele_id, carburant, cylindree, puissance_ch, nombre_cylindres, transmission) VALUES
    (1, 1, 'Essence', 2.5, 203, 4, 'Automatique');

INSERT OR IGNORE INTO voiture (id, modele_id, couleur, prix, kilometrage, etat, supprime_le) VALUES
    (1, 1, 'Noir', 25000.00, 0, 'neuf', NULL);

INSERT OR IGNORE INTO stock (id, voiture_id, variation, motif, user_id, created_at) VALUES
    (1, 1, 10, 'Stock initial', 1, datetime('now'));

INSERT OR IGNORE INTO voiture_prix_historique (id, voiture_id, prix, created_at) VALUES
    (1, 1, 25000.00, datetime('now')),
    (2, 1, 24000.00, datetime('now', '-1 month'));

INSERT OR IGNORE INTO journal_actions_voiture (id, voiture_id, action, details, user_id, auteur) VALUES
    (1, 1, 'creation', 'Voiture #1 (Toyota Camry, Noir) créée (prix : 25000, stock : 10, kilométrage : 0, état : neuf).', 1, 'Directeur Test (directeur)');

INSERT INTO type_action (nom_action)
SELECT actions.nom_action
FROM (
    SELECT 'Connexion echoue' AS nom_action
    UNION ALL SELECT 'Suppression logique'
    UNION ALL SELECT 'Suppression definitive'
    UNION ALL SELECT 'Restauration'
    UNION ALL SELECT 'changement de role'
) AS actions
WHERE NOT EXISTS (
    SELECT 1 FROM type_action existing WHERE existing.nom_action = actions.nom_action
);

INSERT OR IGNORE INTO user_preferences (user_id, language, notifications_enabled)
SELECT id, 'fr', 1 FROM users;
