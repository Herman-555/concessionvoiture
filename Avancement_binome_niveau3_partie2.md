# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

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

## Prérequis : niveau 3, partie 1 validée

- [ ] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** Le lien de réinitialisation n'est pas envoyé par e-mail. Les tests de sécurité ne couvrent pas encore tous les cas.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminée | 2026-12-11 |
| 2 | Alertes du tableau de bord | Terminée | 2026-12-11 |
| 3 | Préférences de l'utilisateur | Terminée | 2026-12-11 |
| 4 | Gestion de la perte de connexion | En cours | — |
| 5 | Contrôle qualité final | En cours | — |
| 6 | Jalon final du niveau 3 et démonstration | À faire | — |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `supprime_le` est rempli) | [x] | 2026-12-11 | ETU 2 |
| Restauration d'un élément | [x] | 2026-12-11 | ETU 2 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 2026-12-11 | ETU 2 |
| Restauration et suppression définitive écrites dans le journal | [x] | 2026-12-11 | ETU 2 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 2026-12-11 | ETU 2 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

La restauration d'un membre restaure aussi ses commandes supprimées avec lui. La suppression définitive du membre supprime ces commandes. Le lien est conservé avec `supprime_avec_membre`.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. La purge est manuelle et réservée au directeur afin d'éviter une suppression automatique de données utiles.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 2026-12-11 | ETU 1 |
| Alerte de commandes en retard | [x] | 2026-12-11 | ETU 1 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 2026-12-11 | ETU 1 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 2026-12-11 | ETU 1 |
| Calcul des alertes réalisé côté base de données | [x] | 2026-12-11 | ETU 1 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe de 2 voitures ou moins; le stock courant est la somme des variations de la table `stock`.
- Critère d'une commande en retard : date limite dépassée pour un draft (48 h après sa création) ou un validated (7 jours après validation). Un bouton « Livrer » fait passer la commande à delivered et retire son échéance; cancelled et delivered ne déclenchent pas d'alerte.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT v.id, ma.nom AS marque, mo.nom AS modele, v.couleur,
       COALESCE(sc.quantite, 0) AS stock
FROM voiture v
JOIN modele mo ON mo.id = v.modele_id
JOIN marque ma ON ma.id = mo.marque_id
LEFT JOIN stock_courant sc ON sc.voiture_id = v.id
WHERE v.supprime_le IS NULL AND COALESCE(sc.quantite, 0) <= 2
ORDER BY stock ASC, ma.nom, mo.nom, v.id;
```

**Requête SQL des commandes en retard :**

```sql
SELECT id, statut, date_limite
FROM commande
WHERE statut IN ('draft', 'validated')
  AND date_limite IS NOT NULL
  AND date_limite < CURRENT_TIMESTAMP
ORDER BY date_limite, id;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (`user_preferences`) ajoutée au schéma | [x] | 2026-12-11 | ETU 1 |
| Choix de la langue (français et anglais pour les libellés principaux) | [x] | 2026-12-11 | ETU 1 |
| Activation et désactivation des alertes du tableau de bord | [x] | 2026-12-11 | ETU 1 |
| Préférences enregistrées côté serveur | [x] | 2026-12-11 | ETU 1 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 2026-12-11 | ETU 1 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les libellés sont rangés dans `app/lang/fr.php` et `app/lang/en.php`. Les clés explicites traduisent les menus, la navigation du compte et les liens d’authentification. Les autres libellés des vues restent dans leur langue actuelle. La langue et l’état des alertes sont enregistrés par compte dans `user_preferences`, puis chargés à chaque connexion.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 2026-12-11 | ETU 1 |
| Saisie du formulaire conservée après l'échec | [x] | 2026-12-11 | ETU 1 |
| Bouton pour réessayer | [x] | 2026-12-11 | ETU 1 |
| Détection de l'état en ligne ou hors ligne | [ ] | — | — |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | — | — |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Inspection de `public/assets/auth.js` uniquement. En cas d'échec réseau, un message s'affiche, les champs restent remplis et le bouton est réactivé. Aucun test avec coupure réseau n'a été réalisé.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Le serveur peut enregistrer l'action avant la perte de la réponse. Un nouvel envoi peut alors créer une seconde action.
Un identifiant unique de requête doit accompagner l'envoi. Le serveur doit mémoriser cet identifiant et ignorer les répétitions.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques 

**Faiblesses connues du projet, expliquées honnêtement :** Le renvoi du lien de réinitialisation par e-mail et la gestion des doublons après une coupure réseau restent à faire. Les parcours complets de démonstration ne sont pas tous testés.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : `05166184b5d43d6989f7f731ff30fe59ec2008ae`**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 3 : préférences utilisateur | Assistant de code | Appliquer la langue aux libellés de navigation essentiels. | `tests/preferences_test.php`  | Vérification des menus sur les pages principales et des liens d’authentification ; le contenu métier reste inchangé. |
| Étapes 1 et 5 : migration | Assistant de code | Analyser et corriger la migration rejouée qui ajoutait deux fois `supprime_le`. | Migration initiale et `--fresh` vérifiées sur une base temporaire. | La migration est ignorée si ses colonnes et contraintes sont déjà présentes. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | 20 min (estimées) | Analyse du schéma, des migrations, du compte et des alertes. | Ajouter les préférences en base et au compte. | Aucun. |
| 2026-12-11 | 30 min (estimées) | Ajout des traductions, du réglage des alertes et tests après reconnexion. | Présenter les changements au binôme. | Aucun. |
| 2026-12-11 | 15 min (estimées) | Vérification des menus et des traductions de navigation. | Relire les libellés avec le binôme. | Aucun. |
| 2026-12-11 | 10 min (estimées) | Revue des migrations de corbeille et correction du doublon de colonne. | Compléter les vérifications de démonstration. | Parcours complet à rejouer. |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Alertes du tableau de bord, suivi du stock, préférences utilisateur, traductions de navigation et correction de migration. |
| Membre 2 (ETU 2) | Corbeille des voitures et membres, restauration, suppression définitive et journalisation des actions. |

---

## Bilan final du projet

**Points réussis :** Les alertes du tableau de bord, les préférences par compte et la corbeille avec restauration sont intégrées.

**Difficultés principales du projet :** Les migrations doivent tenir compte des schémas déjà modifiés. La reprise après perte de réseau reste à compléter.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Les routes contrôlent l'accès, les formulaires envoient les données et les requêtes préparées les transmettent à la base.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Les propositions sont ciblées, relues dans le code et vérifiées par des tests avant validation.

**Points à reprendre avec l'enseignant :** Envoi réel du lien de réinitialisation et stratégie d'idempotence des formulaires.
