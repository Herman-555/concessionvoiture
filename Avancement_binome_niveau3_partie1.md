# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Le schéma SQL crée deux fois `HistoriqueCommande` et bloque son chargement.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | En cours | — |
| 2 | Vérification de l'adresse e-mail | Terminé | 2026-12-11 |
| 3 | Journal des actions sensibles | Terminé | 2026-12-11 |
| 4 | Historique des changements de statut des commandes | Terminé | 2026-12-11 |
| 5 | Tests de sécurité de la partie 1 | En cours | — |
| 6 | Jalon de la partie 1 | En cours | — |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-11 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-11 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [ ] | 2026-12-11 | ETU 1 |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-11 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-11 | ETU 1 |
| Message identique que le compte existe ou non | [ ] | 2026-12-11 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-11 | ETU 1 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 15 minutes, pour limiter le temps d'utilisation en cas de fuite.
- Jeton stocké en clair ou haché, avec la raison : Haché en SHA-256 ; le jeton brut n'est pas conservé en base.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Il limite le temps pendant lequel un lien volé peut servir.\
Son usage unique empêche une seconde modification du mot de passe.\
Le hachage réduit le risque si la base est copiée.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 2026-12-11 | ETU 2 |
| Lien de vérification envoyé à l'inscription | [x] | 2026-12-11 | ETU 2 |
| Renvoi possible du lien | [x] | 2026-12-11 | ETU 2 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 2026-12-11 | ETU 2 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 2026-12-11 | ETU 2 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 2026-12-11 | ETU 2 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

La connexion est bloquée jusqu'à confirmation. Le compte doit prouver qu'il reçoit les e-mails à cette adresse.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-12-11 | ETU 2 |
| Connexions échouées enregistrées | [x] | 2026-12-11 | ETU 2 |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-11 | ETU 2 |
| Changements de rôle enregistrés | [x] | 2026-12-11 | ETU 2 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 2026-12-11 | ETU 2 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-11 | ETU 2 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-11 | ETU 2 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion échouée | Repérer les tentatives d'accès non abouties. |
| Suppression logique ou définitive | Tracer les suppressions de véhicules. |
| Changement de rôle | Repérer les changements de privilèges. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-12-11 | ETU 2 |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-12-11 | ETU 2 |
| Affichage chronologique dans le détail d'une commande | [x] | 2026-12-11 | ETU 2 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-11 | ETU 2 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| draft | validated, cancelled | Gestionnaire ou directeur |
| validated | delivered | Gestionnaire ou directeur |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Non exécuté. |
| Jeton de réinitialisation déjà utilisé | Refusé | Non exécuté. |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Non exécuté ; le code renvoie des réponses différentes. |
| Plusieurs demandes rapprochées | Limite appliquée | Non exécuté ;  |
| Accès au journal avec un compte non administrateur | Refus (403) | Non exécuté ; route non autorisée|
| Changement de statut non autorisé par un utilisateur | Refus | Non exécuté ; route réservée au gestionnaire et au directeur dans le code. |

**Autres tests réalisés :** `php tests/profile_test.php` tenté ; il s’arrête car `schema.sql` crée deux fois `HistoriqueCommande`.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails) — le transport e-mail n'y est pas expliqué.
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration — le lien de réinitialisation n'est pas envoyé.

**Adresse du dernier commit :** `6639a8f626b131690f1e302e4f6d1e3636345a4e`

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Historique des changements de statut des commandes | Assistant de code | Analyser l’historique et les transitions de statut. | Code et commits examinés ; test non exécuté. | Résumé ajouté au suivi. |
| Vérification de l’adresse e-mail | Codex  | Analyser l’inscription, la confirmation et le changement d’adresse. | Code et commits examinés ; test non exécuté. | Résumé ajouté au suivi. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**


---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | 1h20min   | Analyse du flux de réinitialisation et des protections des jetons | Envoyer le lien par e-mail et uniformiser la réponse. | Aucun. |
| 2026-12-11 | 3h15min (estimees) | Vérification du code e-mail, du journal et de l’historique des commandes, . | Tester ces parcours. | Aucun test dédié repéré. |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Authentification initiale, gestion du mot de passe, interface et tableau de bord. |
| Membre 2 (ETU 2) | Commandes, filtres, journal des actions, historique des statuts et vérification d'e-mail. |

---

## Bilan de la partie 1

**Points réussis :** Vérification d'e-mail, journal filtrable et transitions de commande sont présents.

**Difficultés principales :** La réinitialisation n'envoie pas son lien. Le schéma bloque le test existant.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Un jeton temporaire et à usage unique réduit les risques si un lien est récupéré.

**Points à reprendre avec l'enseignant :** La remise à niveau du schéma et la protection contre l'énumération des comptes.
