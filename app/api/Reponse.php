<?php

namespace App\api;
use Flight;

class Reponse
{
    public static function ok($data, int $code = 200): void
    {
        Flight::json($data, $code);
    }

    public static function erreur(array $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code);
    }
}