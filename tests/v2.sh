#!/usr/bin/env bash
set -euo pipefail

BASE="${BASE:-http://localhost:8000/api/v2}"
REFERENCE_DIR="${V2_REFERENCE_DIR:-${TMPDIR:-/tmp}/v2-reference}"
MODE="${1:-compare}"

if [[ "$MODE" != "record" && "$MODE" != "compare" ]]; then
    echo "Usage: $0 [record|compare]" >&2
    exit 2
fi

mkdir -p "$REFERENCE_DIR"
TMP_DIR="$(mktemp -d)"

curl -sS "$BASE/commandes" > "$TMP_DIR/liste.json"
curl -sS "$BASE/commandes?statut=draft" > "$TMP_DIR/filtre_statut.json"
curl -sS "$BASE/commandes?limite=5&decalage=0" > "$TMP_DIR/premiere_page.json"
curl -sS "$BASE/commandes?limite=5&decalage=5" > "$TMP_DIR/decalage_5.json"
curl -sS "$BASE/commandes?page=2&limite=5&statut=payee" > "$TMP_DIR/parametres_cahier.json"
curl -sS "$BASE/health/db" > "$TMP_DIR/health_db.json"
curl -sS "$BASE/route-inconnue" > "$TMP_DIR/route_inconnue.json"

if [[ "$MODE" == "record" ]]; then
    cp "$TMP_DIR"/*.json "$REFERENCE_DIR/"
    echo "Références v2 enregistrées dans $REFERENCE_DIR"
    exit 0
fi

if [[ ! -f "$REFERENCE_DIR/liste.json" ]]; then
    echo "Références absentes. Enregistre-les d'abord avec : $0 record" >&2
    exit 2
fi

STATUS=0
for RESPONSE in "$TMP_DIR"/*.json; do
    NAME="$(basename "$RESPONSE")"
    if [[ ! -f "$REFERENCE_DIR/$NAME" ]]; then
        echo "Référence manquante : $REFERENCE_DIR/$NAME" >&2
        STATUS=1
        continue
    fi
    if ! diff -u "$REFERENCE_DIR/$NAME" "$RESPONSE"; then
        STATUS=1
    fi
done

if [[ "$STATUS" -eq 0 ]]; then
    echo "Les 7 réponses v2 sont identiques aux références."
fi
exit "$STATUS"
