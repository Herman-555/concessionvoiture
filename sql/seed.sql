-- Données initiales (seed) de l'application Concession Voiture

-- Rôles disponibles (id = 1 : membre par défaut)
INSERT OR IGNORE INTO roles (id, nom) VALUES
    (1, 'membre'),
    (2, 'directeur'),
    (3, 'gestionnaire'),
    (4, 'responsable financier');

-- Comptes de test (mot de passe commun : password123)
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

-- 7 clients de démonstration supplémentaires (mot de passe : password123).
INSERT OR IGNORE INTO users (id, nom, email, email_verified_at, password, telephone) VALUES
    (5, 'Aina Rakoto', 'aina@concession.com', CURRENT_TIMESTAMP, '$2y$10$QjbmzYwTrsse9Tu8c.9t0..1W2.7Xd8m17SBl4eg.eYCdg6I.Hi4G', '0340000005'),
    (6, 'Mamy Randria', 'mamy@concession.com', CURRENT_TIMESTAMP, '$2y$10$QjbmzYwTrsse9Tu8c.9t0..1W2.7Xd8m17SBl4eg.eYCdg6I.Hi4G', '0340000006'),
    (7, 'Lova Andria', 'lova@concession.com', CURRENT_TIMESTAMP, '$2y$10$QjbmzYwTrsse9Tu8c.9t0..1W2.7Xd8m17SBl4eg.eYCdg6I.Hi4G', '0340000007'),
    (8, 'Hery Rabe', 'hery@concession.com', CURRENT_TIMESTAMP, '$2y$10$QjbmzYwTrsse9Tu8c.9t0..1W2.7Xd8m17SBl4eg.eYCdg6I.Hi4G', '0340000008'),
    (9, 'Soa Ranaivo', 'soa@concession.com', CURRENT_TIMESTAMP, '$2y$10$QjbmzYwTrsse9Tu8c.9t0..1W2.7Xd8m17SBl4eg.eYCdg6I.Hi4G', '0340000009'),
    (10, 'Tiana Rasoanaivo', 'tiana@concession.com', CURRENT_TIMESTAMP, '$2y$10$QjbmzYwTrsse9Tu8c.9t0..1W2.7Xd8m17SBl4eg.eYCdg6I.Hi4G', '0340000010'),
    (11, 'Fara Rakotobe', 'fara@concession.com', CURRENT_TIMESTAMP, '$2y$10$QjbmzYwTrsse9Tu8c.9t0..1W2.7Xd8m17SBl4eg.eYCdg6I.Hi4G', '0340000011');

INSERT OR IGNORE INTO user_roles (user_id, role_id) VALUES
    (5, 1), (6, 1), (7, 1), (8, 1), (9, 1), (10, 1), (11, 1);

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

-- Catégories, marques et modèles pour diversifier les listes.
INSERT OR IGNORE INTO categorie (id, nom) VALUES
    (4, 'coupé'), (5, 'compacte'), (6, 'break'), (7, 'pick-up');

INSERT OR IGNORE INTO marque (id, nom, pays_origine, date_creation) VALUES
    (3, 'Honda', 'Japon', '1948-09-24'),
    (4, 'Hyundai', 'Corée du Sud', '1967-12-29'),
    (5, 'Peugeot', 'France', '1810-01-01'),
    (6, 'Renault', 'France', '1899-02-25'),
    (7, 'BMW', 'Allemagne', '1916-03-07'),
    (8, 'Mercedes-Benz', 'Allemagne', '1926-06-28'),
    (9, 'Kia', 'Corée du Sud', '1944-12-11'),
    (10, 'Tesla', 'États-Unis', '2003-07-01'),
    (11, 'Nissan', 'Japon', '1933-12-26'),
    (12, 'Volkswagen', 'Allemagne', '1937-05-28'),
    (13, 'Mazda', 'Japon', '1920-01-30'),
    (14, 'Audi', 'Allemagne', '1909-07-16'),
    (15, 'Subaru', 'Japon', '1953-07-15');

INSERT OR IGNORE INTO modele (id, nom, annee_sortie, marque_id, categorie_id) VALUES
    (2, 'Mustang', 2024, 2, 4),
    (3, 'Civic', 2023, 3, 5),
    (4, 'CR-V', 2024, 3, 2),
    (5, 'Tucson', 2024, 4, 2),
    (6, '208', 2023, 5, 3),
    (7, 'Clio', 2024, 6, 3),
    (8, 'X5', 2023, 7, 2),
    (9, 'Classe C', 2024, 8, 1),
    (10, 'Sportage', 2024, 9, 2),
    (11, 'Model 3', 2024, 10, 1),
    (12, 'Qashqai', 2023, 11, 2),
    (13, 'Golf', 2024, 12, 5),
    (14, 'CX-5', 2023, 13, 2),
    (15, 'A3', 2024, 14, 5),
    (16, 'Forester', 2023, 15, 2);

INSERT OR IGNORE INTO modele_specs_moteur (modele_id, carburant, cylindree, puissance_ch, nombre_cylindres, transmission) VALUES
    (2, 'Essence', 2.3, 315, 4, 'Automatique'),
    (3, 'Essence', 1.5, 180, 4, 'Manuelle'),
    (4, 'Hybride', 2.0, 204, 4, 'Automatique'),
    (5, 'Hybride', 1.6, 230, 4, 'Automatique'),
    (6, 'Essence', 1.2, 100, 3, 'Manuelle'),
    (7, 'Essence', 1.0, 90, 3, 'Manuelle'),
    (8, 'Diesel', 3.0, 286, 6, 'Automatique'),
    (9, 'Diesel', 2.0, 200, 4, 'Automatique'),
    (10, 'Hybride', 1.6, 230, 4, 'Automatique'),
    (11, 'Électrique', 0.0, 283, NULL, 'Automatique'),
    (12, 'Essence', 1.3, 158, 4, 'Automatique'),
    (13, 'Essence', 1.5, 150, 4, 'Manuelle'),
    (14, 'Diesel', 2.2, 184, 4, 'Automatique'),
    (15, 'Essence', 1.5, 150, 4, 'Automatique'),
    (16, 'Essence', 2.5, 182, 4, 'Automatique');

-- 30 voitures supplémentaires (IDs 2 à 31), réparties sur 15 modèles.
INSERT OR IGNORE INTO voiture (id, modele_id, couleur, prix, kilometrage, etat, supprime_le) VALUES
    (2, 2, 'Bleu', 42000, 0, 'neuf', NULL),
    (3, 2, 'Noir', 36500, 18400, 'occasion', NULL),
    (4, 3, 'Blanc', 28500, 0, 'neuf', NULL),
    (5, 3, 'Rouge', 21900, 32600, 'occasion', NULL),
    (6, 4, 'Gris', 39800, 0, 'neuf', NULL),
    (7, 4, 'Noir', 31500, 41200, 'occasion', NULL),
    (8, 5, 'Blanc', 36900, 0, 'neuf', NULL),
    (9, 5, 'Bleu', 28700, 39800, 'occasion', NULL),
    (10, 6, 'Jaune', 22500, 0, 'neuf', NULL),
    (11, 6, 'Gris', 15800, 52100, 'occasion', NULL),
    (12, 7, 'Rouge', 21800, 0, 'neuf', NULL),
    (13, 7, 'Blanc', 14900, 63400, 'occasion', NULL),
    (14, 8, 'Noir', 78500, 0, 'neuf', NULL),
    (15, 8, 'Gris', 54900, 47600, 'occasion', NULL),
    (16, 9, 'Argent', 58900, 0, 'neuf', NULL),
    (17, 9, 'Noir', 38900, 58300, 'occasion', NULL),
    (18, 10, 'Vert', 37200, 0, 'neuf', NULL),
    (19, 10, 'Blanc', 26900, 44700, 'occasion', NULL),
    (20, 11, 'Blanc', 44900, 0, 'neuf', NULL),
    (21, 11, 'Rouge', 32800, 35200, 'occasion', NULL),
    (22, 12, 'Bleu', 33500, 0, 'neuf', NULL),
    (23, 12, 'Gris', 24600, 61800, 'occasion', NULL),
    (24, 13, 'Noir', 32900, 0, 'neuf', NULL),
    (25, 13, 'Blanc', 22500, 49100, 'occasion', NULL),
    (26, 14, 'Rouge', 41500, 0, 'neuf', NULL),
    (27, 14, 'Gris', 29800, 57300, 'occasion', NULL),
    (28, 15, 'Bleu', 38900, 0, 'neuf', NULL),
    (29, 15, 'Noir', 27600, 44100, 'occasion', NULL),
    (30, 16, 'Vert', 35900, 0, 'neuf', NULL),
    (31, 16, 'Argent', 24800, 69400, 'occasion', NULL);

INSERT OR IGNORE INTO voiture_prix_historique (voiture_id, prix, created_at)
SELECT v.id, v.prix, datetime('now') FROM voiture v
WHERE v.id BETWEEN 2 AND 31
  AND NOT EXISTS (SELECT 1 FROM voiture_prix_historique h WHERE h.voiture_id = v.id);

INSERT OR IGNORE INTO journal_actions_voiture (voiture_id, action, details, user_id, auteur)
SELECT v.id, 'creation', 'Voiture #' || v.id || ' (' || ma.nom || ' ' || mo.nom || ', ' || v.couleur || ') créée depuis les données de démonstration.', 1, 'Directeur Test (directeur)'
FROM voiture v
JOIN modele mo ON mo.id = v.modele_id
JOIN marque ma ON ma.id = mo.marque_id
WHERE v.id BETWEEN 2 AND 31
  AND NOT EXISTS (SELECT 1 FROM journal_actions_voiture j WHERE j.voiture_id = v.id AND j.action = 'creation');

-- 20 commandes réparties sur le mois courant pour alimenter listes, alertes et graphiques.
INSERT OR IGNORE INTO commande (id, date_commande, user_id, statut, date_limite) VALUES
    (1, date('now', '-19 days'), 5, 'delivered', NULL),
    (2, date('now', '-18 days'), 6, 'delivered', NULL),
    (3, date('now', '-17 days'), 7, 'delivered', NULL),
    (4, date('now', '-15 days'), 8, 'delivered', NULL),
    (5, date('now', '-13 days'), 9, 'delivered', NULL),
    (6, date('now', '-11 days'), 10, 'delivered', NULL),
    (7, date('now', '-9 days'), 11, 'delivered', NULL),
    (8, date('now', '-7 days'), 5, 'delivered', NULL),
    (9, date('now', '-18 days'), 6, 'validated', datetime(date('now', '-18 days') || ' 08:00:00', '+7 days')),
    (10, date('now', '-4 days'), 7, 'validated', datetime(date('now', '-4 days') || ' 08:00:00', '+7 days')),
    (11, date('now', '-3 days'), 8, 'validated', datetime(date('now', '-3 days') || ' 08:00:00', '+7 days')),
    (12, date('now', '-1 day'), 9, 'validated', datetime(date('now', '-1 day') || ' 08:00:00', '+7 days')),
    (13, date('now'), 10, 'validated', datetime(date('now') || ' 08:00:00', '+7 days')),
    (14, date('now', '-5 days'), 11, 'draft', datetime(date('now', '-5 days') || ' 08:00:00', '+48 hours')),
    (15, date('now', '-4 days'), 5, 'draft', datetime(date('now', '-4 days') || ' 08:00:00', '+48 hours')),
    (16, date('now', '-2 days'), 6, 'draft', datetime(date('now', '-2 days') || ' 08:00:00', '+48 hours')),
    (17, date('now', '-1 day'), 7, 'draft', datetime(date('now', '-1 day') || ' 08:00:00', '+48 hours')),
    (18, date('now'), 8, 'draft', datetime(date('now') || ' 08:00:00', '+48 hours')),
    (19, date('now', '-10 days'), 9, 'cancelled', NULL),
    (20, date('now', '-2 days'), 10, 'cancelled', NULL);

-- Lignes détaillées : les prix sont des instantanés du prix de vente.
INSERT OR IGNORE INTO ligne_commande (id, commande_id, voiture_id, quantite, prix_unitaire) VALUES
    (1, 1, 2, 1, 42000), (2, 1, 22, 1, 33500),
    (3, 2, 3, 1, 36500), (4, 3, 4, 2, 28500),
    (5, 4, 5, 1, 21900), (6, 4, 23, 1, 24600),
    (7, 5, 6, 1, 39800), (8, 6, 7, 1, 31500),
    (9, 7, 8, 1, 78500), (10, 8, 9, 1, 28700),
    (11, 9, 10, 2, 22500), (12, 10, 11, 1, 15800),
    (13, 11, 12, 1, 21800), (14, 12, 13, 1, 14900),
    (15, 12, 24, 1, 32900), (16, 13, 14, 1, 78500),
    (17, 14, 15, 1, 54900), (18, 15, 16, 1, 58900),
    (19, 16, 17, 1, 38900), (20, 17, 18, 1, 37200),
    (21, 18, 19, 1, 26900), (22, 19, 20, 1, 44900),
    (23, 20, 21, 1, 32800), (24, 3, 25, 1, 22500);

-- Historique des transitions déjà réalisées pour les détails de commande.
INSERT OR IGNORE INTO HistoriqueCommande (id, commande_id, statut_precedent, statut_nouveau, user_id, created_at) VALUES
    (1, 1, 'draft', 'validated', 2, datetime(date('now', '-19 days') || ' 09:00:00')),
    (2, 1, 'validated', 'delivered', 2, datetime(date('now', '-18 days') || ' 09:00:00')),
    (3, 2, 'draft', 'validated', 2, datetime(date('now', '-18 days') || ' 09:00:00')),
    (4, 2, 'validated', 'delivered', 2, datetime(date('now', '-17 days') || ' 09:00:00')),
    (5, 3, 'draft', 'validated', 2, datetime(date('now', '-17 days') || ' 09:00:00')),
    (6, 3, 'validated', 'delivered', 2, datetime(date('now', '-16 days') || ' 09:00:00')),
    (7, 4, 'draft', 'validated', 2, datetime(date('now', '-15 days') || ' 09:00:00')),
    (8, 4, 'validated', 'delivered', 2, datetime(date('now', '-14 days') || ' 09:00:00')),
    (9, 5, 'draft', 'validated', 2, datetime(date('now', '-13 days') || ' 09:00:00')),
    (10, 5, 'validated', 'delivered', 2, datetime(date('now', '-12 days') || ' 09:00:00')),
    (11, 6, 'draft', 'validated', 2, datetime(date('now', '-11 days') || ' 09:00:00')),
    (12, 6, 'validated', 'delivered', 2, datetime(date('now', '-10 days') || ' 09:00:00')),
    (13, 7, 'draft', 'validated', 2, datetime(date('now', '-9 days') || ' 09:00:00')),
    (14, 7, 'validated', 'delivered', 2, datetime(date('now', '-8 days') || ' 09:00:00')),
    (15, 8, 'draft', 'validated', 2, datetime(date('now', '-7 days') || ' 09:00:00')),
    (16, 8, 'validated', 'delivered', 2, datetime(date('now', '-6 days') || ' 09:00:00')),
    (17, 9, 'draft', 'validated', 2, datetime(date('now', '-17 days') || ' 09:00:00')),
    (18, 19, 'draft', 'cancelled', 2, datetime(date('now', '-10 days') || ' 10:00:00')),
    (19, 20, 'draft', 'cancelled', 2, datetime(date('now', '-2 days') || ' 10:00:00'));

-- Mouvements d'entrée, puis sorties pour les commandes validées ou livrées.
INSERT OR IGNORE INTO stock (id, voiture_id, variation, motif, user_id, created_at)
SELECT v.id, v.id, CASE WHEN v.id IN (29, 31) THEN 1 WHEN v.id = 30 THEN 2 ELSE 8 END,
       'Stock initial de démonstration', 2, datetime('now', '-30 days')
FROM voiture v WHERE v.id BETWEEN 2 AND 31;

WITH ventes AS (
    SELECT lc.voiture_id, SUM(lc.quantite) AS quantite
    FROM ligne_commande lc
    JOIN commande c ON c.id = lc.commande_id
    WHERE c.statut IN ('validated', 'delivered')
    GROUP BY lc.voiture_id
), mouvements AS (
    SELECT voiture_id, quantite,
           ROW_NUMBER() OVER (ORDER BY voiture_id) AS numero
    FROM ventes
)
INSERT OR IGNORE INTO stock (id, voiture_id, variation, motif, user_id, created_at)
SELECT 31 + numero, voiture_id, -quantite,
       'Ventes des commandes de démonstration', 2, datetime('now')
FROM mouvements;
