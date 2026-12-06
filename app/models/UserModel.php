<?php

namespace App\models;

use Flight;

class UserModel
{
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

    private static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}