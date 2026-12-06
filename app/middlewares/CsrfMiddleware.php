<?php
// app/middlewares/CsrfMiddleware.php
namespace App\middlewares;

use Flight;

/*
! Remarque pour Tsimbina :
! Pour un appel AJAX, ajoutez l'en-tête : fetch('/expenses/1', { method: 'POST', headers: { 'X-CSRF-Token': '<?= csrf_token() ?>' } });

*/
class CsrfMiddleware
{
    private const SESSION_KEY = '_csrf_token';
    private const FIELD_NAME  = '_csrf';
    private const HEADER_NAME = 'X-CSRF-Token';

    public static function token(): string
    {
        self::ensureSession();
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    public static function fieldName(): string
    {
        return self::FIELD_NAME;
    }

    public static function handle(): void
    {
        self::ensureSession();
        self::token(); // garantit qu'il existe pour les pages GET suivantes

        $method = strtoupper(Flight::request()->method);
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $sent = $_POST[self::FIELD_NAME]
            ?? Flight::request()->getHeader(self::HEADER_NAME)
            ?? '';

        if (!is_string($sent) || !hash_equals($_SESSION[self::SESSION_KEY], $sent)) {
            Flight::halt(403, 'Session expirée ou jeton CSRF invalide. Rechargez la page et réessayez.');
        }
    }

    private static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}