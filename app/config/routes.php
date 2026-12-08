<?php
declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\ErrorController;
use App\Controller\ExampleController;
use App\Controller\HealthController;
use App\Controller\HelloController;
use App\Controller\HomeController;
use App\Controller\VoitureController;
use App\Controller\VoitureCreationController;
use App\Controller\CorbeilleController;
use App\Controller\ModeleController;
use App\Controller\MarqueController;
use App\Controller\UtilisateurController;
use App\Controller\CommandeController;

// Une route délègue le traitement HTTP à une méthode de contrôleur.
Flight::route('GET /', [AuthController::class, 'loginForm']);
Flight::route('GET /health/db', [HealthController::class, 'database']);
Flight::route('GET /hello/@name', [HelloController::class, 'show']);
Flight::route('GET /example/search', [ExampleController::class, 'search']);
Flight::route('POST /example/submit', [ExampleController::class, 'submit']);

Flight::route('GET /login', [AuthController::class, 'loginForm']);
Flight::route('POST /login', [AuthController::class, 'login']);
Flight::route('GET /signup', [AuthController::class, 'signupForm']);
Flight::route('POST /signup', [AuthController::class, 'signup']);
Flight::route('GET /forgot-password', [AuthController::class, 'forgotForm']);
Flight::route('POST /forgot-password', [AuthController::class, 'forgotPassword']);
Flight::route('GET /reset-password', [AuthController::class, 'resetForm']);
Flight::route('POST /reset-password', [AuthController::class, 'resetPassword']);
Flight::route('GET /account', [AuthController::class, 'account']);
Flight::route('POST /account/profile', [AuthController::class, 'updateProfile']);
Flight::route('POST /account/password', [AuthController::class, 'changePassword']);
Flight::route('GET /auth/session', [AuthController::class, 'session']);
Flight::route('POST /logout', [AuthController::class, 'logout']);
Flight::route('GET /voitures', [VoitureController::class, 'liste']);
Flight::route('GET /voitures/create', [VoitureCreationController::class, 'formulaire']);
Flight::route('POST /voitures/create', [VoitureCreationController::class, 'enregistrer']);
Flight::route('GET /voitures/@id/edit', [VoitureController::class, 'formulaireModification']);
Flight::route('POST /voitures/@id/edit', [VoitureController::class, 'modifier']);
Flight::route('GET /corbeille', [CorbeilleController::class, 'afficher']);
Flight::route('POST /voitures/@id/supprimer', [CorbeilleController::class, 'supprimer']);
Flight::route('POST /corbeille/@id/restaurer', [CorbeilleController::class, 'restaurer']);
Flight::route('POST /corbeille/@id/supprimer-definitivement', [CorbeilleController::class, 'supprimerDefinitivement']);
Flight::route('GET /historique', [VoitureController::class, 'historique']);
Flight::route('GET /marques/create', [MarqueController::class, 'formulaireCreation']);
Flight::route('POST /marques/create', [MarqueController::class, 'enregistrer']);
Flight::route('GET /modeles/create', [ModeleController::class, 'formulaireInformations']);
Flight::route('POST /modeles/create/specifications', [ModeleController::class, 'validerInformations']);
Flight::route('POST /modeles/create/enregistrer', [ModeleController::class, 'enregistrerAvecSpecifications']);
Flight::route('GET /voitures/@id', [VoitureController::class, 'detail']);
Flight::route('GET /utilisateurs', [UtilisateurController::class, 'liste']);
Flight::route('GET /utilisateurs/create', [UtilisateurController::class, 'formulaireCreation']);
Flight::route('POST /utilisateurs/create', [UtilisateurController::class, 'creer']);
Flight::route('GET /utilisateurs/@id/edit', [UtilisateurController::class, 'formulaireModification']);
Flight::route('POST /utilisateurs/@id/edit', [UtilisateurController::class, 'modifier']);
Flight::route('POST /utilisateurs/@id/supprimer', [UtilisateurController::class, 'supprimer']);
Flight::route('GET /utilisateurs/@id', [UtilisateurController::class, 'detail']);
Flight::route('GET /create-commande', [CommandeController::class, 'pageCreation']);
Flight::route('POST /create-commande', [CommandeController::class, 'createCommande']);
Flight::route('GET /mes-commandes', [CommandeController::class, 'mesCommandes']);
Flight::route('GET /mes-commandes/@id', [CommandeController::class, 'detailCommande']);

Flight::map('notFound', [new ErrorController(Flight::app()), 'notFound']);
