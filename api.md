
## API v1

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| GET | `/api/v1/commandes` | Lister les commandes | 200 |
| GET | `/api/v1/commandes/{id}` | Lire une commande et ses détails | 200, 404 |
| POST | `/api/v1/commandes` | Créer une commande | 201, 400 |
| PUT | `/api/v1/commandes/{id}` | Modifier une commande | 200, 400 |
| DELETE | `/api/v1/commandes/{id}` | Supprimer une commande | 204 |

Exemples Bash (`ID` doit désigner une commande existante pour GET, PUT et DELETE) :

```bash
BASE='http://localhost:8000'
ID=1


# GET /api/v1/commandes
curl -i "$BASE/api/v1/commandes"
# 200: [{"id":1,"date_commande":"2026-12-15","statut":"draft", ...}]

# GET /api/v1/commandes/{id}
curl -i "$BASE/api/v1/commandes/$ID"
# 200: {"id":1,"date_commande":"2026-11-26","statut":"delivered","lignes":[],"historique":[]}
# 404: {"erreur":["Commande introuvable"]}

# POST /api/v1/commandes
curl -i -X POST "$BASE/api/v1/commandes" \
  -H 'Content-Type: application/json' \
  --data-raw '{"date_commande":"2026-12-15","user_id":5,"statut":"draft"}'
# 201: {"message":"Commande créée avec succès","commande":{}}
# 400: {"erreur":{"statut":"Le statut doit être l’un des suivants : draft, validated, cancelled, delivered."}}

# PUT /api/v1/commandes/{id}
curl -i -X PUT "$BASE/api/v1/commandes/$ID" \
  -H 'Content-Type: application/json' \
  --data-raw '{"date_commande":"2026-12-15","user_id":5,"statut":"draft"}'
# 200: {"message":"Commande modifiée avec succès","commande":{}}
# 400: même format d’erreur que POST

# DELETE /api/v1/commandes/{id}
curl -i -X DELETE "$BASE/api/v1/commandes/$ID"
# 204: aucun contenu
```

Le retrait est prévu le **30 juin 2027 à 23:59:59 UTC**.
```

## API v2

La v2 expose actuellement la vérification de la base et la liste des commandes. Elle renvoie les commandes dans `data` et les informations de pagination dans `meta`.

| Verbe | Adresse | Paramètres de requête | Description | Codes |
|---|---|---|---|---|
| GET | `/api/v2/health/db` | aucun | Vérifier la connexion à la base | 200 |
| GET | `/api/v2/commandes` | `statut`, `limite`, `decalage` | Lister les commandes, avec filtre facultatif par statut et pagination par décalage | 200 |

### Paramètres de `GET /api/v2/commandes`

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `statut` | chaîne | aucun | Filtre les commandes par statut exact, par exemple `draft`, `validated`, `delivered` ou `cancelled`. |
| `limite` | entier positif | aucun | Nombre maximal de commandes. Une valeur supérieure à 1000 est ramenée à 1000. Si elle est absente ou inférieure à 1, aucune limite n'est appliquée. |
| `decalage` | entier | `0` | Nombre de commandes à ignorer avant de retourner les résultats. Les valeurs négatives sont ramenées à 0. |

Exemple : récupérer jusqu'à 10 commandes `validated` à partir de la 21e :

```bash
BASE='http://localhost:8000'
curl -i "$BASE/api/v2/commandes?statut=validated&limite=10&decalage=20"
```

Exemple de réponse `200` :

```json
{
  "data": [
    {
      "id": 1,
      "client": "Rakoto",
      "montant": { "valeur": 15000, "devise": "MGA" },
      "statut": "validated",
      "date_commande": "2026-12-15"
    }
  ],
  "meta": {
    "page": 3,
    "limite": 10,
    "decalage": 20,
    "total": 42
  }
}
```

`meta.page` est calculé à partir de `decalage` et `limite`. Si `limite` est absente, toutes les lignes correspondantes sont renvoyées et `meta.limite` vaut `null`.

Les routes v2 inconnues renvoient actuellement `404` avec le format d'erreur commun de l'API : `{"erreur":["Route introuvable"]}`. La v2 ne propose pas encore les opérations de lecture détaillée, création, modification ou suppression.

## Migration v1 vers v2

1. Utiliser les routes v2 disponibles dans le serveur.
2. Centraliser l’URL de base de l’API dans le client.
3. Remplacer `/api/v1` par `/api/v2` et adapter les champs/réponses selon le contrat v2.
4. Tester le client sur v2 avant le retrait prévu de v1.
