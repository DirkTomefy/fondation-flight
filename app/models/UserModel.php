<?php

namespace App\models;

use Flight;
use PDOException;

class UserModel
{
    private const DUMMY_HASH = '$2y$10$JoE3GwIeWkHlIWlDISdoie/kbHpXZYQMQ3jqIxOmNIgW1BCyH/LA6';

    
    public static function findByEmail(string $email)
    {
        $user = Flight::db()->fetchRow(
            'SELECT * FROM users WHERE email = ?',
            [self::normalizeEmail($email)]
        );

     
        return ($user === null || count($user) === 0) ? null : $user;
    }

   
    public static function create(string $name, string $email, string $passwordHash): int
    {
        return (int) Flight::db()->insert('users', [
            'name'          => trim($name),
            'email'         => self::normalizeEmail($email),
            'password_hash' => $passwordHash,
            'role'          => 'user',
        ]);
    }

  
    /**
     * @return array{errors: array<string,string>, id: ?int}  errors vide = compte créé
     */
    public static function register(string $name, string $email, string $password, string $confirm): array
    {
        $errors = self::validateRegistration($name, $email, $password, $confirm);
        if ($errors) {
            return ['errors' => $errors, 'id' => null];
        }

        try {
            $id = self::create($name, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $e) {
            //! 23000 = violation d'unicité (deux inscriptions simultanées avec le même e-mail)
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            return ['errors' => ['email' => 'Cette adresse e-mail est déjà utilisée.'], 'id' => null];
        }

        return ['errors' => [], 'id' => $id];
    }

    /** @return array<string,string> message par champ (vide si tout est valide) */
    public static function validateRegistration(string $name, string $email, string $password, string $confirm): array
    {
        $name  = trim($name);
        $email = self::normalizeEmail($email);
        $errors = [];

        if ($name === '' || mb_strlen($name) > 80) {
            $errors['name'] = 'Le nom est obligatoire (80 caractères maximum).';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif (self::findByEmail($email) !== null) {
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


    /**
     * TODO J1-06 : compter les échecs et refuser si le compte est bloqué (toujours null).
     */
    public static function authenticate(string $email, string $password)
    {
        $user = self::findByEmail($email);

        $hash = $user !== null ? (string) $user['password_hash'] : self::DUMMY_HASH;
        $ok   = password_verify($password, $hash);

        return ($ok && $user !== null) ? $user : null;
    }

  
    static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}