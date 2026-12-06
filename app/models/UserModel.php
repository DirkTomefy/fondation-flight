<?php

namespace App\models;

use Flight;
use PDOException;

class UserModel
{
    private const DUMMY_HASH = '$2y$10$JoE3GwIeWkHlIWlDISdoie/kbHpXZYQMQ3jqIxOmNIgW1BCyH/LA6';
    private const MAX_ATTEMPTS = 5;  
    private const LOCK_MINUTES = 15;  
    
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


   public static function authenticate(string $email, string $password)
    {
        $user = self::findByEmail($email);
 
        if ($user === null) {
            password_verify($password, self::DUMMY_HASH);
            return null;
        }
 
        $id = (int) $user['id'];
 
        if (!empty($user['locked_until'])) {
            if ($user['locked_until'] > self::now()) {
                password_verify($password, self::DUMMY_HASH);
                return null;
            }
            self::clearFailures($id);
            $user['failed_attempts'] = 0;
        }
 
        if (password_verify($password, (string) $user['password_hash'])) {
            if ((int) $user['failed_attempts'] > 0 || !empty($user['locked_until'])) {
                self::clearFailures($id);
            }
            return $user;
        }
 
        self::recordFailure($id, (int) $user['failed_attempts']);
        return null;
    }

  
    static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

   private static function recordFailure(int $userId, int $previousAttempts): void
    {
        $attempts = $previousAttempts + 1;
        $data     = ['failed_attempts' => $attempts];
 
        if ($attempts >= self::MAX_ATTEMPTS) {
            $data['locked_until'] = gmdate('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60);
        }
 
        Flight::db()->update('users', $data, 'id = ?', [$userId]);
    }
 
    private static function clearFailures(int $userId): void
    {
        Flight::db()->update('users', ['failed_attempts' => 0, 'locked_until' => null], 'id = ?', [$userId]);
    }


   
    public static function lockMinutesLeft(string $email): int
    {
        $user = self::findByEmail($email);
 
        if ($user === null || empty($user['locked_until']) || $user['locked_until'] <= self::now()) {
            return 0;
        }
 
        $seconds = strtotime($user['locked_until'] . ' UTC') - time();
 
        return max(1, (int) ceil($seconds / 60));
    }
 
}