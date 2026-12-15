# Partie 7 — Créer la version 2

## Changements réalisés

- La v1 applique maintenant `CommandePresenterV1` avec `array_map`, en conservant les champs bruts et le format de réponse déjà renvoyé par le modèle.
- La v2 applique `CommandePresenterV2` aux lignes du modèle. Elle renvoie les champs `date_commande` et `montant` au format demandé.
- `GET /api/v2/commandes` accepte `page`, `limite` et `statut`. La page vaut `1` par défaut, la limite `10` (maximum `1000`), et `meta` contient `page`, `limite` et le total filtré.
- Les erreurs de paramètres invalides et les routes v2 inconnues utilisent l’enveloppe `{ "erreur": { "code", "message", "champs" } }`.
- Le modèle n’a pas été modifié. La v2 réutilise `obtenirToutes()` et ses filtres, son total, sa limite et son décalage.

## Exemple d’appel

```sh
curl -s "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=payee"
curl -s "http://localhost:8000/api/v1/commandes"
```

## Réponses aux questions

### 1. Pourquoi ne pas dupliquer le SQL entre v1 et v2 ?

Les deux versions lisent les mêmes commandes depuis le modèle. Elles partagent donc les requêtes, les filtres et le calcul du total; chaque présentateur adapte ensuite les lignes au format JSON de sa version.

### 2. Où ajouter une nouvelle règle de validation ? Combien de fichiers ?

Les règles métier communes sont centralisées dans `Commande::valider()` du modèle. Une nouvelle règle commune se définit à cet endroit, dans un seul fichier. Chaque contrôleur garde la responsabilité de transformer les erreurs en format propre à sa version.

### 3. Quel changement aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne pas l’avoir fait ?

Des paramètres optionnels de pagination ou de filtre auraient pu être ajoutés tout en gardant les appels sans paramètres compatibles. Ils ne sont pas ajoutés ici pour réserver l’évolution du contrat à la v2 et préserver le comportement attendu par les clients v1.

## Vérification

Les appels `curl` ci-dessus sont fournis comme commandes de vérification. Ils n’ont pas été exécutés dans cette livraison. Le modèle est resté intact.
