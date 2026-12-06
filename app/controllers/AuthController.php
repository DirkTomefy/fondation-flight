<?php

namespace App\controllers;

use App\models\UserModel;
use Flight;

class AuthController
{

    public function showRegister(): void
    {
        view('auth/register', ['errors' => [], 'old' => []]);
    }

    public function register(): void
    {
        $data = Flight::request()->data;

        $name     = trim((string) ($data['name'] ?? ''));
        $email    = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $confirm  = (string) ($data['password_confirm'] ?? '');

        $result = UserModel::register($name, $email, $password, $confirm);

        if (!$result['errors']) {
            // TODO J1-14F : flash('Compte créé, vous pouvez vous connecter.')
            Flight::redirect('/login');
            return;
        }

        Flight::response()->status(422);
        view('auth/register', [
            'errors' => $result['errors'],
            'old'    => ['name' => $name, 'email' => $email], // jamais le mot de passe
        ]);
    }


    public function showLogin(): void
    {
        if (!empty($_SESSION['user_id'])) {
            Flight::redirect('/');
            return;
        }

        $expired = !empty($_SESSION['session_expired']);
        unset($_SESSION['session_expired']);

        view('auth/login', ['error' => null, 'old' => [], 'expired' => $expired]);
    }

   public function login(): void
    {
        $data     = Flight::request()->data;
        $email    = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
 
        $user = UserModel::authenticate($email, $password);
 
        if ($user === null) {
            $minutes = UserModel::lockMinutesLeft($email);
 
            Flight::response()->status($minutes > 0 ? 429 : 401);
            view('auth/login', [
                'error'   => $minutes > 0
                    ? 'Trop de tentatives : compte bloqué. Réessayez dans ' . $minutes . ' minute' . ($minutes > 1 ? 's' : '') . '.'
                    : 'E-mail ou mot de passe incorrect.', 
                'old'     => ['email' => $email],
                'expired' => false,
            ]);
            return;
        }
 
        session_regenerate_id(true); 
        $_SESSION['user_id']       = (int) $user['id'];
        $_SESSION['user_name']     = (string) $user['name'];
        $_SESSION['last_activity'] = time();
 
        Flight::redirect('/');
    }


    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();

        Flight::redirect('/login');
    }
}