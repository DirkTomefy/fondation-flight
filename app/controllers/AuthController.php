<?php

namespace App\controllers;

use App\models\UserModel;
use Flight;
use PDOException;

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
        $email    = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $confirm  = (string) ($data['password_confirm'] ?? '');

        $errors = $this->validate($name, $email, $password, $confirm);

        if (!$errors) {
            try {
                UserModel::create($name, $email, password_hash($password, PASSWORD_DEFAULT));

                Flight::redirect('/login');
                return;
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
        }

        // Erreur : on réaffiche le formulaire (jamais le mot de passe)
        Flight::response()->status(422);
        view('auth/register', [
            'errors' => $errors,
            'old'    => ['name' => $name, 'email' => $email],
        ]);
    }

    /** @return array<string,string> message par champ */
    private function validate(string $name, string $email, string $password, string $confirm): array
    {
        $errors = [];

        if ($name === '' || mb_strlen($name) > 80) {
            $errors['name'] = 'Le nom est obligatoire (80 caractères maximum).';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif (UserModel::findByEmail($email) !== null) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif (strlen($password) > 72) { // limite de bcrypt
            $errors['password'] = 'Le mot de passe ne doit pas dépasser 72 caractères.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }

        return $errors;
    }
}