<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Jeton CSRF : prouve que le formulaire vient bien de notre site,
 * et pas d'une page piégée qui essaierait d'agir à la place de l'utilisateur.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(): void
    {
        $envoye = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($envoye) || !hash_equals(self::token(), $envoye)) {
            http_response_code(419);
            exit('Le formulaire a expiré. Recharge la page et réessaie.');
        }
    }
}
