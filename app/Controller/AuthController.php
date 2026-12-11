<?php
declare(strict_types=1);

namespace App\Controller;

use App\Middleware\AuthMiddleware;
use App\Model\PreferenceUtilisateur;
use App\Service\AuthService;
use flight\Engine;

final class AuthController
{
    private AuthService $auth;
    private AuthMiddleware $middleware;
    /** @var array{environment:string} */
    private array $authConfig;

    public function __construct(private Engine $app)
    {
        $this->auth = $app->get('authService');
        $this->middleware = $app->get('authMiddleware');
        $this->authConfig = $app->get('auth.config');
    }

    public function loginForm(): void
    {
        $this->app->render('auth/login');
    }

    public function signupForm(): void
    {
        $this->app->render('auth/signup');
    }

    public function verifyEmail(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        $verified = $this->auth->verifierAdresseEmail($token);
        $this->app->render('auth/message', [
            'message' => $verified
                ? 'Adresse e-mail vérifiée. Vous pouvez vous connecter.'
                : 'Ce lien de vérification est invalide ou expiré. Vous pouvez en demander un nouveau.',
        ]);
    }

    public function resendVerificationForm(): void
    {
        $this->app->render('auth/resend-verification');
    }

    public function resendVerification(): void
    {
        $data = $this->app->request()->data;
        $resultat = $this->auth->renvoyerLienVerification((string) ($data->email ?? ''));
        $this->app->json($resultat['body'], $resultat['status']);
    }

    public function forgotForm(): void
    {
        $this->app->render('auth/forgot-password');
    }

    public function resetForm(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        if (!$this->auth->jetonReinitialisationValide($token)) {
            $this->app->render('auth/message', [
                'message' => 'Autorisation invalide ou expirée. Vérifiez d’abord votre e-mail et votre téléphone.',
            ]);
            return;
        }
        $this->app->render('auth/reset-password', ['token' => $token]);
    }

    public function signup(): void
    {
        $data = $this->app->request()->data;
        $resultat = $this->auth->inscrire(
            (string) ($data->nom ?? ''),
            (string) ($data->email ?? ''),
            (string) ($data->telephone ?? ''),
            (string) ($data->password ?? ''),
            (string) ($data->confirm_password ?? '')
        );

        $this->app->json($resultat['body'], $resultat['status']);
    }

    public function login(): void
    {
        $data = $this->app->request()->data;
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        $resultat = $this->auth->connecter(
            (string) ($data->email ?? ''),
            (string) ($data->password ?? ''),
            $ip
        );

        if (isset($resultat['session'])) {
            $_SESSION['app_language'] = ($resultat['session']['language'] ?? 'fr') === 'en' ? 'en' : 'fr';
            $this->ecrireCookie($resultat['session']['token'], $resultat['session']['expires_at']);
        }

        $this->app->json($resultat['body'], $resultat['status']);
    }

    public function forgotPassword(): void
{
        $data = $this->app->request()->data;
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        $resultat = $this->auth->autoriserReinitialisation(
            (string) ($data->email ?? ''),
            (string) ($data->telephone ?? ''),
            $ip
        );
        $this->app->json($resultat['body'], $resultat['status']);
    }

    public function resetPassword(): void
    {
        $data = $this->app->request()->data;
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        $resultat = $this->auth->reinitialiserMotDePasse(
            (string) ($data->token ?? ''),
            (string) ($data->password ?? ''),
            (string) ($data->confirm_password ?? ''),
            $ip
        );

        $this->app->json($resultat['body'], $resultat['status']);
    }

    public function account(): void
    {
        $user = $this->middleware->exigerConnexion(true);
        if ($user === null) {
            return;
        }
        $this->app->render('auth/account', ['user' => $user]);
    }

    public function updatePreferences(): void
    {
        $user = $this->middleware->exigerConnexion(false);
        if ($user === null) {
            return;
        }

        $data = $this->app->request()->data->getData();
        $langueBrute = $data['language'] ?? null;
        $notificationsBrutes = $data['notifications_enabled'] ?? '0';
        $langue = is_string($langueBrute) ? $langueBrute : '';
        $notifications = is_scalar($notificationsBrutes) ? (string) $notificationsBrutes : '';
        $erreurs = [];
        if (!in_array($langue, ['fr', 'en'], true)) {
            $erreurs['language'] = 'Choisissez le français ou l’anglais.';
        }
        if (!in_array($notifications, ['0', '1'], true)) {
            $erreurs['notifications_enabled'] = 'Valeur de notification invalide.';
        }
        if ($erreurs !== []) {
            $this->app->json([
                'ok' => false,
                'message' => 'Vérifiez vos préférences.',
                'errors' => $erreurs,
            ], 422);
            return;
        }

        (new PreferenceUtilisateur($this->app->get('db')))->enregistrer(
            (int) $user['id'],
            $langue,
            $notifications === '1'
        );
        $_SESSION['app_language'] = $langue;

        $this->app->json([
            'ok' => true,
            'message' => 'Vos préférences ont été enregistrées.',
            'redirect' => '/account',
        ]);
    }

    public function updateProfile(): void
    {
        $user = $this->middleware->exigerConnexion(false);
        if ($user === null) {
            return;
        }

        $data = $this->app->request()->data->getData();
        if (array_key_exists('role', $data) || array_key_exists('role_id', $data)) {
            $this->app->json([
                'ok' => false,
                'message' => 'Le rôle ne peut pas être modifié depuis le profil.',
                'errors' => ['role' => 'Ce champ n’est pas accepté.'],
            ], 422);
            return;
        }

        $resultat = $this->auth->modifierProfil(
            (int) $user['id'],
            (string) ($data['nom'] ?? '')
        );
        $this->app->json($resultat['body'], $resultat['status']);
    }

    public function requestEmailChange(): void
    {
        $user = $this->middleware->exigerConnexion(false);
        if ($user === null) {
            return;
        }
        $data = $this->app->request()->data;
        $resultat = $this->auth->demanderChangementEmail(
            (int) $user['id'],
            (string) ($data->email ?? '')
        );
        $this->app->json($resultat['body'], $resultat['status']);
    }

    public function changePassword(): void
    {
        $user = $this->middleware->exigerConnexion(false);
        if ($user === null) {
            return;
        }

        $data = $this->app->request()->data;
        $resultat = $this->auth->changerMotDePasse(
            (int) $user['id'],
            (string) ($data->ancien_password ?? ''),
            (string) ($data->password ?? ''),
            (string) ($data->confirm_password ?? '')
        );
        $this->app->json($resultat['body'], $resultat['status']);
    }

    public function session(): void
    {
        $user = $this->middleware->exigerConnexion(false);
        if ($user === null) {
            return;
        }
        $this->app->json(['ok' => true, 'user' => $user]);
    }

    public function logout(): void
    {
        $this->auth->deconnecter($this->middleware->extraireJeton());
        $this->ecrireCookie('', time() - 3600);
        if ($this->middleware->estRequeteJson()) {
            $this->app->json(['ok' => true, 'message' => 'Déconnexion réussie.', 'redirect' => '/login']);
            return;
        }
        $this->app->redirect('/login');
    }

    private function ecrireCookie(string $valeur, int $expiration): void
    {
        setcookie('concession_voiture_auth', $valeur, [
            'expires' => $expiration,
            'path' => '/',
            'secure' => $this->authConfig['environment'] !== 'development',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }
}
