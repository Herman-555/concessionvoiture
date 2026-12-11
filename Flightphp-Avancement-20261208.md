# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Herman-555 |
| ETU 1 (numéro étudiant du membre 1) | 4024|
| Membre 2 (nom, prénom) | kingcoder22 |
| ETU 2 (numéro étudiant du membre 2) | 3954|
| Contexte choisi (gargote, papeterie, autre) | Autre : concession automobile |
| Nom du projet | Concession Voiture (`concessionvoiture`) |
| Adresse du dépôt Git | https://github.com/Herman-555/concessionvoiture.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :**

1. **`tests/auth_test.php` obsolète et en échec** : le script référence encore l'ancien squelette (`library`, cookie `library_auth`, route `/verify-email`, table `auth_login_attempts`, `var/mail.log`) au lieu de `Concession Voiture`, `concession_voiture_auth` et `tentatives_connexion`.
2. **Absence de jeton CSRF sur les formulaires POST classiques** (`/voitures/create`, `/voitures/@id/edit`, `/voitures/@id/supprimer`, `/corbeille/*`, `/marques/create`, `/modeles/create/*`, `/utilisateurs/*`, `/logout`), la protection reposant uniquement sur `SameSite=Strict`.
3. **Configuration de démarrage et sessions PHP** : `public/index.php` force `display_errors = 1` avant le chargement de `.env` (`APP_DEBUG`) ; `app/config/bootstrap.php` appelle `session_start()` sans dossier local dédié (erreurs `Permission denied` sur `C:\xampp\tmp` relevées dans `var/app.log`) ; `.env.example` laisse `JWT_SECRET` vide (exception levée à la connexion si non généré).
4. **Incohérences mineures et routes résiduelles** : dans `app/views/modele-specifications.php`, `onsubmit` désactive tous les `<button>`, ce qui empêche l'envoi de `name="retour"` ; `VoitureController::detail`, `UtilisateurController::detail` et `ErrorController::notFound` renvoient du JSON au lieu d'une vue 404 pour les requêtes navigateur ; `Marque.php`, `Modele.php` et `Categorie.php` mélangent style objet inutilisé et méthodes statiques ; les routes d'exemple (`/health/db`, `/hello/@name`, `/example/*`) restent publiques ; la config MySQL affichée dans `services.php`/`.env.example` est incompatible avec le SQL spécifique SQLite (`||`, `ON CONFLICT(...) DO UPDATE`) et `database/migrate.php`.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 2026-12-05 |
| 2 | Commandes et lignes de commande | Terminé | 2026-12-08|
| 3 | Tri, recherche et filtres | Terminé| 2026-12-05|
| 4 | Formulaires complets | Terminé| 2026-12-05 |
| 5 | Suppression logique et suppression définitive | Terminé| 2026-12-05 |
| 6 | Tableau de bord | Terminé | 2026-12-11|
| 7 | Profil et paramètres | Terminé | 2026-12-08 |
| 8 | Navigation et retours à l'utilisateur | Terminé| 2026-12-05|
| 9 | Design finalisé | Bloqué | 2026-12-11|
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 2026-12-05| ETU 2|
| Liste des produits avec leur catégorie | [x] | 2026-12-05 | ETU 2 |
| Détail d'un produit | [x] | 2026-12-05| ETU 2|
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 2026-12-05| ETU 2|
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 2026-12-05| ETU 1|

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

- **Normalisation du catalogue automobile (`sql/schema.sql`)** : séparation en `categorie`, `marque`, `modele` (`marque_id`, `categorie_id`), `modele_specs_moteur` (`modele_id` `UNIQUE` avec `ON DELETE CASCADE` pour la relation 1-1 moteur), `voiture` (`modele_id`, `etat`, `supprime_le`) et `voiture_prix_historique` (`voiture_id` avec `ON DELETE CASCADE` pour conserver l'évolution des prix à chaque création/modification).
- **Intégrité référentielle (`PRAGMA foreign_keys = ON` dans `app/config/services.php`)** : `ON DELETE RESTRICT` sur `modele(marque_id, categorie_id)` et `voiture(modele_id)` afin d'empêcher la suppression d'une marque, d'une catégorie ou d'un modèle encore utilisé par des véhicules.
- **Contraintes métier et droits** : contrainte SQL `CHECK (etat IN ('neuf', 'occasion'))` sur `voiture.etat`, complétée par une validation stricte côté serveur dans `VoitureCreationController` et `VoitureController` (`prix` numérique `>= 0`, `stock` et `kilometrage` entiers `>= 0`, existence de `modele_id` vérifiée). L'accès en lecture (`/voitures`, `/voitures/@id`) est ouvert aux 4 rôles, tandis que l'écriture est restreinte à `gestionnaire` et `directeur` via `AuthMiddleware::exigerRole(...)`.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [ ] | … | … |
| Création d'une commande avec plusieurs lignes | [ ] | … | … |
| Prix unitaire copié dans la ligne (`unit_price`) | [ ] | … | … |
| Total de la commande recalculé à chaque modification des lignes | [ ] | … | … |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [ ] | … | … |
| Liste et détail d'une commande avec le client et les lignes | [ ] | … | … |
| Un utilisateur ne modifie que ses propres commandes | [ ] | … | … |
| Annulation d'une commande par le gestionnaire | [ ] | … | … |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

…

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

…

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 2025-12-05 | ETU 2|
| Recherche textuelle avec délai de déclenchement | [x] | 2025-12-05| ETU 2|
| Filtres (statut, date, catégorie) | [x] | 2025-12-05| ETU 2|
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 2025-12-05| ETU 2|
| Message clair quand aucun résultat ne correspond | [x] | 2025-12-05| ETU 2|

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

1. Dans `app/views/voitures.php`, le formulaire `#filtres` (`GET /voitures`) écoute les saisies avec un debounce de 600 ms (`setTimeout` + `AbortController`), appelle `fetch('/voitures?...&ajax=1')`, met à jour l'URL via `history.replaceState` puis recharge la vue (les liens de tri et pagination conservent aussi `tri`, `ordre`, `recherche`, `modele_id`, `etat`, `limit`).
2. `VoitureController::liste()` récupère les paramètres query (`$this->app->request()->query`), borne la page (`max(1, ...)`) et l'ordre (`ASC`/`DESC`), puis appelle `Voiture::getAllVoituresAvecModeleMarqueCategorie()`.
3. `Voiture` filtre la colonne de tri via une liste blanche (`$tris`), construit dynamiquement les clauses `WHERE` avec des paramètres nommés préparés (`LIKE :recherche`, `modele.id = :modele_id`, `voiture.etat = :etat`), calcule le total via `COUNT(*) OVER()` et applique `LIMIT :limite OFFSET :offset`.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 10 000 voitures insérées dans une base SQLite temporaire et interrogées via `Voiture::getAllVoituresAvecModeleMarqueCategorie(10, 0, 'prix', 'DESC', ['recherche' => 'Rouge', 'modele_id' => '1', 'etat' => 'occasion'])` : 1 000 lignes correspondantes trouvées, 10 retournées en **5,75 ms**.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Connexion (`POST /login`) | E-mail valide (`FILTER_VALIDATE_EMAIL`), mot de passe non vide, limite 5 échecs / 15 min par IP et e-mail | « Saisissez une adresse e-mail valide. », « Saisissez votre mot de passe. », « Adresse e-mail ou mot de passe incorrect. », « Trop de tentatives. Réessayez dans 15 minutes. » |
| Inscription (`POST /signup`) | `nom` non vide (max 120 car.), `email` valide et unique (max 254 car.), `telephone` (6 à 20 chiffres après normalisation), `password` (6–128 car.) = `confirm_password` | « Saisissez un nom (120 caractères maximum). », « Saisissez une adresse e-mail valide. », « Saisissez un numéro de téléphone valide. », « Le mot de passe doit contenir entre 6 et 128 caractères. », « Les mots de passe ne correspondent pas. » |
| Mot de passe oublié & réinitialisation (`POST /forgot-password`, `POST /reset-password`) | E-mail + téléphone valides et concordants (5 tentatives / 15 min), jeton hexadécimal 64 car. non expiré et non utilisé, nouveau mot de passe 6–128 car. + confirmation | « Adresse e-mail ou téléphone incorrect. », « Autorisation invalide ou expirée. Recommencez. », « Trop de tentatives. Réessayez dans 15 minutes. » |
| Voiture création / édition (`POST /voitures/create`, `POST /voitures/@id/edit`) | Tous champs requis (`modele_id`, `couleur`, `prix`, `stock`, `kilometrage`, `etat`), `etat` dans `['neuf', 'occasion']`, `prix >= 0`, `stock` et `kilometrage` entiers `>= 0`, `modele_id` existant | « Ce champ est obligatoire. », « Choisissez un état valide. », « Saisissez une valeur positive. », « Saisissez un entier positif ou nul. », « Choisissez un modèle existant. » |
| Marque (`POST /marques/create`) | `nom`, `pays_origine`, `date_creation` obligatoires, date valide au format `Y-m-d` | « Ce champ est obligatoire. », « Saisissez une date valide. » |
| Modèle en 2 étapes (`POST /modeles/create/specifications`, `/modeles/create/enregistrer`) | Étape 1 : `nom` requis, `annee_sortie` entier `[1886, année+1]`, `marque_id` et `categorie_id` existants. Étape 2 : `carburant`, `cylindree`, `puissance_ch` requis ; valeurs numériques `> 0` | « Ce champ est obligatoire. », « Saisissez une année valide. », « Choisissez une marque existante. », « Choisissez une catégorie existante. », « Saisissez un nombre supérieur à zéro. » |
| Utilisateur création / édition (`POST /utilisateurs/create`, `POST /utilisateurs/@id/edit`) | `nom` (1–120 car.), `email` valide et unique (`exclureId` en édition), `telephone` (6–20 chiffres), `role_id` existant ; mot de passe 6–128 car. + confirmation à la création ; protection du dernier directeur en édition | « Cette adresse e-mail est déjà utilisée. », « Choisissez un rôle valide. », « Impossible de retirer le rôle directeur au dernier directeur. » |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

- **Voitures — suppression logique (`Voiture::supprimerLogiquement`)** : renseigne `voiture.supprime_le = CURRENT_TIMESTAMP` sans toucher à `voiture_prix_historique` et enregistre l'action `'suppression_logique'` dans `journal_actions_voiture`. La voiture disparaît des listes/détails (`/voitures`, `/voitures/@id`) mais reste restaurable depuis `/corbeille`.
- **Voitures — suppression définitive (`Voiture::supprimerDefinitivement`)** : réservée aux rôles `gestionnaire` et `directeur` (`CorbeilleController`) et autorisée uniquement sur une voiture déjà en corbeille (`supprime_le IS NOT NULL`). L'action `'suppression_definitive'` est journalisée avant le `DELETE FROM voiture` (la table `journal_actions_voiture` n'a volontairement pas de clé étrangère sur `voiture_id` afin de conserver la trace d'audit), tandis que `voiture_prix_historique` est supprimée automatiquement par `ON DELETE CASCADE`.
- **Utilisateurs (`Utilisateur::supprimer`)** : suppression directe réservée au `directeur`, avec blocage de l'auto-suppression et de la suppression du dernier `directeur`. Les rôles, sessions et jetons de réinitialisation liés disparaissent par `ON DELETE CASCADE`, tandis que `journal_actions_voiture.user_id` passe à `NULL` (`ON DELETE SET NULL`) tout en conservant le libellé `auteur`.
- **Référentiels (`categorie`, `marque`, `modele`)** : protégés par `ON DELETE RESTRICT` vis-à-vis des modèles et voitures liés.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 2026-12-11 | ETU 1 |
| Chiffre d'affaires | [x] | 2026-12-11 | ETU 1 |
| Commandes en attente | [x] | 2026-12-11 | ETU 1 |
| Choix de la période | [x] | 2026-12-11 | ETU 1 |
| Graphique d'évolution adapté à la donnée | [x] | 2026-12-11 | ETU 1 |
| Totaux identiques à ceux des listes | [ ] | … | … |

**Type de graphique choisi et justification :**

| Donnée | Graphique | Explication |
|---|---|---|
| Nombre de commandes | Barres (histogramme) | Les barres représentent des quantités discrètes par période et facilitent leur comparaison. |
| Chiffre d'affaires | Courbe (ligne) | La courbe relie les valeurs pour rendre visibles les tendances, les hausses, les baisses et les variations saisonnières. |

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT
    COUNT(DISTINCT CASE WHEN c.date_commande <= :date_limite_total THEN c.id END) AS nombre_commandes,
    COUNT(DISTINCT CASE WHEN c.date_commande = :date_du_jour THEN c.id END) AS commandes_du_jour,
    COUNT(DISTINCT CASE WHEN c.statut = 'draft'
                              AND c.date_commande <= :date_limite_attente THEN c.id END) AS commandes_en_attente,
    COALESCE(SUM(CASE WHEN c.statut IN ('validated', 'delivered')
                           AND c.date_commande <= :date_limite_ca
                      THEN l.quantite * l.prix_unitaire END), 0) AS chiffre_affaires
FROM commande c
LEFT JOIN ligne_commande l ON l.commande_id = c.id;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** On envoie une requête avec `role=directeur` et `role_id=2` au profil : le serveur répond `422` et le nom, l'e-mail et le rôle du compte restent inchangés. Il vérifie aussi la modification du nom et de l'e-mail, le rejet d'un ancien mot de passe incorrect, puis le changement et l'utilisation du nouveau mot de passe.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Les actions POST (`/voitures/create`, `/voitures/@id/edit`, `/voitures/@id/supprimer`, `/corbeille/*`, `/marques/create`, `/modeles/create/enregistrer`, `/utilisateurs/*`) suivent le pattern PRG (*Post-Redirect-Get*) avec `Flash::definir()` / `$this->app->redirect(...)` pour éviter les re-soumissions au rafraîchissement, et les listes `/voitures`, `/utilisateurs` et `/historique` conservent leurs filtres, tri et pagination dans l'URL (`GET`). Limite constatée à corriger au niveau 1 : dans `app/views/modele-specifications.php`, le `onsubmit` désactive tous les `<button>`, ce qui empêche l'envoi de `name="retour"` lorsque l'utilisateur clique sur « Retour ».

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Certaines pages ne sont pas encore adaptees pour mobiles, Des UI trop grands.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** `https://github.com/Herman-555/concessionvoiture/commit/e06fe7372767a7512df43ed819bb2793dbfa79dc` (`dev`, mergé dans `main` via `288676c`)

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Prérequis (Auth & Squelette) | Assistant IA (IDE) | Générer la base FlightPHP, le service JWT, l'inscription/connexion et la protection par rôles | Relecture du code (`AuthService`, `JwtService`, `AuthMiddleware`) et tests manuels sur `/login`, `/signup`, `/account` | Adaptation du flux de réinitialisation sans serveur mail (vérification par e-mail + téléphone), renommage des tables et du cookie en `concession_voiture_auth` |
| Étapes 1, 3, 4, 5, 8 (Catalogue, filtres, corbeille, journal) | Assistant IA (IDE) | Corriger `VoitureCreationController`, ajouter l'édition, la journalisation globale, le CRUD utilisateurs et les wireframes | Exécution des parcours sur le serveur local, contrôle des droits par rôle et lecture des journaux dans `var/app.log` | Correction du passage des arguments à `AuthMiddleware`, ajout des colonnes `user_id`/`auteur` à `journal_actions_voiture`, ajout de `_nav.php` et `errors/403.php` |
| Prérequis & Étape 10 (Base SQLite, README, bilan) | Antigravity (Assistant IA) | Identifier les points fragiles du niveau 1, créer `sql/schema.sql` et `sql/seed.sql`, nettoyer `README.md`, benchmarker la recherche (10 000 lignes) et compléter le suivi | Exécution de `php database/migrate.php --fresh`, test direct en SQLite mémoire (`PRAGMA foreign_keys = ON`) et script de mesure sur 10 000 voitures (`5,75 ms`) | Ajout d'un repli `DROP TABLE` dans `migrate.php --fresh` lorsque `unlink()` échoue sous Windows (fichier verrouillé par l'IDE), suppression des 3 anciens scripts `sql/2026-*.sql` |
| Étape 7 (Profil et paramètres) | Assistant IA (Codex) | Ajouter la modification du profil et du mot de passe, avec protection contre la modification du rôle | `php -l` sur les fichiers PHP modifiés et `php tests/profile_test.php` (test HTTP avec base SQLite temporaire) | Routes `/account/profile` et `/account/password`, validation serveur, formulaires sur `/account` et test d'injection de champs rôle |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

1Lors de la mise en place de `php database/migrate.php --fresh`, la suppression par `unlink()` sur Windows a échoué avec un warning (`Resource temporarily unavailable`) lorsque la base était ouverte dans l'IDE, laissant les anciennes données en place. Repéré en exécutant `migrate.php --fresh` puis en interrogeant les tables, et corrigé en vidant les tables via `DROP TABLE` si `unlink()` échoue.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

La séparation entre **suppression logique** (`supprime_le`) et **suppression définitive** avec gestion des clés étrangères : tant qu'une voiture est dans la corbeille, sa ligne et son historique de prix restent en base (filtrés par `supprime_le IS NULL`) et peuvent être restaurés. Au moment de la suppression définitive, les tables dépendantes comme `voiture_prix_historique` sont nettoyées automatiquement grâce à `ON DELETE CASCADE`, tandis que le journal d'actions (`journal_actions_voiture`) ne possède pas de clé étrangère sur `voiture_id` pour garder une trace d'audit même après disparition de l'enregistrement.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-05 (matin) | ~5 h | Initialisation du squelette FlightPHP (`bb9bb3b`, `0bc52a8`), configuration SQLite/env, authentification complète JWT/session, hachage des mots de passe et limitation de tentatives (`035f01d`, `97b9a26`) | Module métier voitures, filtres et gestion des utilisateurs | Adaptation du flux de test et de réinitialisation sans envoi d'e-mail |
| 2026-12-05 (après-midi) | ~2 h | Ajout du catalogue véhicules (`categorie`, `marque`, `modele`, `modele_specs_moteur`, `voiture`, `voiture_prix_historique`), liste paginée/filtrée/triée, détail, création marque/modèle/voiture et corbeille (`6789ba5`) | Réparation du merge, édition de voiture, historique global et contrôle des rôles | Conflit de merge sur la branche `liste` (PR #1 annulée via `dc14335` puis réintégrée via PR #2 `08d6924`) |
| 2026-12-07 | ~9 h | Correction de `VoitureCreationController`, ajout de la modification de voiture et du journal global d'actions (`54aa5af`), CRUD utilisateurs pour `directeur`, barre `_nav.php`, page `403`, `wireframes.md` et `diagramme.png` (`e06fe73`, merge `main` `288676c`) | Étapes 2 (commandes), 6 (tableau de bord), 7 (profil), 9 (design) et mise à jour des tests | Erreur d'arguments sur `AuthMiddleware` dans `VoitureCreationController`, table `journal_actions_voiture` absente avant migration, warnings `session_start()` sous `C:\xampp\tmp` |
| 2026-12-08 | ~1 h | Consolidation SQL dans `sql/schema.sql` et `sql/seed.sql`, ajout de `--fresh` dans `database/migrate.php`, nettoyage du `README.md`, test de charge 10 000 lignes (`5,75 ms`) et audit des points fragiles niveau 1 | Corriger les points fragiles listés (CSRF, `tests/auth_test.php`, `modele-specifications.php`) puis démarrer les étapes 2, 6, 7 et 9 | Verrouillage de `var/concession_voiture.db` sur Windows empêchant `unlink()` (contourné par `DROP TABLE` dans `migrate.php --fresh`) |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1 — `Herman-555`, 4024) | Squelette FlightPHP, configuration `.env`/services, authentification (`AuthController`, `AuthService`, `JwtService`, `AuthMiddleware`), protection des routes par rôle, CRUD utilisateurs (`UtilisateurController`, `Utilisateur`), modification voiture et journal global (`journal_actions_voiture`), correction `VoitureCreationController`, `wireframes.md`, `diagramme.png`, consolidation `schema.sql`/`seed.sql` et `README.md` |
| Membre 2 (ETU 2 — `kingcoder22` / Randriamirado Alan Solofoniaina, 3954) | Modélisation métier (`Categorie`, `Marque`, `Modele`, `Voiture`, `modele_specs_moteur`, `voiture_prix_historique`), liste des voitures avec tri/recherche/filtres/pagination, page détail voiture, création marque, création modèle en 2 étapes, création voiture, corbeille et suppression logique/définitive (`CorbeilleController`), service `Flash` et notifications (`_notification.php`) |

---

## Bilan du binôme

**Points réussis :** Authentification sécurisée, séparation claire des droits sur rôles; recherche/tri/pagination côté serveur performante (`5,75 ms` sur 10 000 lignes), traçabilité complète des actions et recréation propre de la base SQLite via `sql/schema.sql` et `sql/seed.sql`.

**Difficultés principales du projet :** Coordination Git lors du merge de branches, contrôleurs métier ajoutés ensuite.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routage HTTP avec FlightPHP (séparation `GET`/`POST`, paramètres `@id`, réponses HTML vs JSON), validation stricte côté serveur, requêtes PDO préparées et transactions SQL (`beginTransaction`/`commit`/`rollBack`), pattern *Post-Redirect-Get* (PRG) avec messages flash, contrôle d'accès par middleware et gestion des clés étrangères (`RESTRICT`, `CASCADE`, `SET NULL`).

**Points à reprendre avec l'enseignant :** protection CSRF avec FlightPHP sur les formulaires classiques.
