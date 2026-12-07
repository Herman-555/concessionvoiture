# Wireframes — Concession Voiture

Wireframes basse fidélité correspondant aux écrans implémentés dans `app/views/`.

---

## 1. Connexion (`GET /login`) & Inscription (`GET /signup`)

```text
+--------------------------------------------------+
|                Concession Voiture                |
|  Connexion                                       |
|                                                  |
|  Adresse e-mail                                  |
|  [                                             ] |
|  <message erreur champ>                          |
|                                                  |
|  Mot de passe                                    |
|  [                                             ] |
|  <message erreur champ>                          |
|                                                  |
|  [ Se connecter ]                                |
|  <statut / retour JSON>                          |
|                                                  |
|  Mot de passe oublié ?  (/forgot-password)       |
|  Pas encore de compte ? Créer un compte (/signup)|
+--------------------------------------------------+
```

---

## 2. Barre de navigation partagée (`_nav.php`)

Générée strictement côté serveur selon le rôle réel en base :

```text
+---------------------------------------------------------------------------------------------------+
| Voitures | [Historique*] | [Créer une voiture**] | [Corbeille**] | [Utilisateurs***] | Mon compte | [Se déconnecter] |
+---------------------------------------------------------------------------------------------------+
*   Visible pour : responsable financier, gestionnaire, directeur
**  Visible pour : gestionnaire, directeur
*** Visible pour : directeur uniquement
```

---

## 3. Liste des voitures (`GET /voitures`)

```text
+---------------------------------------------------------------------------------------------------+
| [Barre de navigation _nav.php]                                                                    |
+---------------------------------------------------------------------------------------------------+
| Liste des voitures                                                                                |
| [Notification succès / erreur]                                                                    |
|                                                                                                   |
| Créer une voiture** | Ouvrir la corbeille** | Historique des actions*                             |
|                                                                                                   |
| [Rechercher...        ] [Tous les modèles v] [Tous les états v]                                   |
| (Recherche en cours… / Erreur de recherche)                                                       |
|                                                                                                   |
| +----+--------+--------+-----------+---------+-------+-------+------+---------------------------+ |
| | ID | Modèle | Marque | Catégorie | Couleur | Prix  | Stock | État | Actions                   | |
| | ↑↓ |   ↑↓   |   ↑↓   |    ↑↓     |   ↑↓    |  ↑↓   |  ↑↓   |      |                           | |
| +----+--------+--------+-----------+---------+-------+-------+------+---------------------------+ |
| | 1  | Camry  | Toyota | berline   | Noir    | 25000 | 10    | neuf | Détail [|Modifier|Supprimer]**|
| +----+--------+--------+-----------+---------+-------+-------+------+---------------------------+ |
|                                                                                                   |
| Page 1 sur 1   [Précédent] [1] [Suivant]                                                          |
+---------------------------------------------------------------------------------------------------+
```

---

## 4. Détail d'une voiture (`GET /voitures/@id`)

```text
+---------------------------------------------------------------------+
| [Barre de navigation _nav.php]                                      |
+---------------------------------------------------------------------+
| Voiture #1                                                          |
| [Notification]                                                      |
| <- Retour vers la liste | [Modifier]** | [Historique global]*       |
| [Supprimer]**                                                       |
|                                                                     |
| Informations principales   | Données liées    | Spécifications moteur|
| - État : neuf            | - Modèle : Camry | - Carburant : Essence|
| - Couleur : Noir         | - Année : 1982   | - Cylindrée : 2.5 L  |
| - Prix : 25000           | - Marque : Toyota| - Puissance : 203 ch |
| - Stock : 10             | - Catégorie      | - Cylindres : 4      |
| - Kilométrage : 0        |                  | - Transmission       |
|                                                                     |
| Historique des prix                                                 |
| - 25000 (enregistré le ...)                                         |
| - 24000 (enregistré le ...)                                         |
|                                                                     |
| Journal des actions* (masqué côté serveur pour le rôle membre)      |
| - Création : Voiture #1 créée... — par Auteur (date)                |
+---------------------------------------------------------------------+
```

---

## 5. Création / Modification de voiture (`GET /voitures/create`, `GET /voitures/@id/edit`)

Réservé aux rôles `gestionnaire` et `directeur`.

```text
+--------------------------------------------------+
| [Barre de navigation _nav.php]                   |
+--------------------------------------------------+
| Créer / Modifier une voiture                     |
| [Notification]                                   |
| (Liens Création : Créer une marque | Créer modèle)|
|                                                  |
| Couleur      [                        ]          |
| Prix         [                        ]          |
| Stock        [                        ]          |
| Kilométrage  [                        ]          |
| Modèle       [ Toyota Camry         v ]          |
| État         [ Neuf                 v ]          |
|                                                  |
| Annuler (/voitures)   [ Enregistrer ]            |
| (Enregistrement en cours…)                       |
+--------------------------------------------------+
```

---

## 6. Corbeille (`GET /corbeille`) & Historique (`GET /historique`)

```text
+---------------------------------------------------------------------+
| [Barre de navigation _nav.php]                                      |
+---------------------------------------------------------------------+
| Corbeille des voitures (gestionnaire, directeur)                    |
| Retour à la liste | Historique des actions                          |
| +--------------------+-------+-------+------+--------------+------+ |
| | Voiture            | Prix  | Stock | État | Supprimée le | Act. | |
| | #2 - Toyota Camry  | 29900 | 2     | occ. | 2026-12-07   | [Restaurer] [Suppr. déf.] |
| +--------------------+-------+-------+------+--------------+------+ |
| (ou : "La corbeille est vide.")                                     |
+---------------------------------------------------------------------+
```

---

## 7. CRUD Utilisateurs (`GET /utilisateurs`, réservé au `directeur`)

```text
+---------------------------------------------------------------------------------------------------+
| [Barre de navigation _nav.php]                                                                    |
+---------------------------------------------------------------------------------------------------+
| Liste des utilisateurs                                                                            |
| [Notification]                                                                                    |
| Créer un utilisateur (/utilisateurs/create)                                                       |
|                                                                                                   |
| [Rechercher...        ] [Tous les rôles v]                                                        |
|                                                                                                   |
| +----+------------+-----------------------+------------+-----------------------+----------------+ |
| | ID | Nom        | E-mail                | Téléphone  | Rôle                  | Actions        | |
| | ↑↓ |    ↑↓      |          ↑↓           |     ↑↓     |          ↑↓           |                | |
| +----+------------+-----------------------+------------+-----------------------+----------------+ |
| | 1  | Directeur  | directeur@concession  | 0340000001 | directeur             | Détail|Modifier|
| | 4  | Membre     | membre@concession     | 0340000004 | membre                | Détail|Modifier|Suppr.|
| +----+------------+-----------------------+------------+-----------------------+----------------+ |
| (Détail & Modification : nom, e-mail, téléphone, rôle uniquement — aucun mot de passe affiché)    |
+---------------------------------------------------------------------------------------------------+
```

---

## 8. Page Accès refusé (`403 — app/views/errors/403.php`)

```text
+--------------------------------------------------+
| [Barre de navigation _nav.php]                   |
+--------------------------------------------------+
| 403 — Accès refusé                               |
| Vous n'avez pas les autorisations nécessaires    |
| pour accéder à cette page.                       |
|                                                  |
| Retour à la liste des voitures | Mon compte      |
+--------------------------------------------------+
```
