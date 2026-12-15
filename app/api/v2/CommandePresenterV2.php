<?php

namespace App\api\v2;
class CommandePresenterV2
{
    public static function presenter(array $c): array
    {
        return [
            'id'            => (int) $c['id'],
            'client'        => $c['client_nom'] ?? $c['client'] ?? '',
            'montant'       => ['valeur' => (int) ($c['montant'] ?? 0), 'devise' => 'MGA'],
            'statut'        => $c['statut'],
            'date_commande' => $c['date_commande'] ?? $c['date_cmd'] ?? null,
        ];
    }
}
