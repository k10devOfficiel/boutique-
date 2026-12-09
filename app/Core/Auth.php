<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Connexion à l'espace vendeur.
 */
final class Auth
{
    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        static $user = null;
        if ($user === null && self::check()) {
            $user = Database::one('SELECT id, nom, identifiant, derniere_connexion FROM users WHERE id = ?', [self::id()]);
        }
        return $user;
    }

    /** Vérifie le mot de passe avec password_verify et ouvre la session. */
    public static function attempt(string $identifiant, string $motDePasse): bool
    {
        $user = Database::one('SELECT id, mot_de_passe FROM users WHERE identifiant = ?', [$identifiant]);
        if (!$user || !password_verify($motDePasse, $user['mot_de_passe'])) {
            return false;
        }
        session_regenerate_id(true); // nouvelle session après connexion
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['admin_vu'] = time();
        Database::query('UPDATE users SET derniere_connexion = NOW() WHERE id = ?', [$user['id']]);
        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['user_id'], $_SESSION['admin_vu']);
        session_regenerate_id(true);
    }

    /** Aucun compte n'existe encore : on propose de créer le premier. */
    public static function needsSetup(): bool
    {
        return (int) Database::value('SELECT COUNT(*) FROM users') === 0;
    }
}
