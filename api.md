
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

## Migration v1 vers v2

1. Attendre la disponibilité des routes v2 dans le serveur.
2. Centraliser l’URL de base de l’API dans le client.
3. Remplacer `/api/v1` par `/api/v2` et adapter les champs/réponses selon le contrat v2.
4. Tester le client sur v2 avant le retrait prévu de v1.
