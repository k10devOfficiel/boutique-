<?php
/**
 * Démarrage de l'application : configuration, chargement automatique des classes,
 * fonctions utilitaires, session et gestion des erreurs.
 */
declare(strict_types=1);

if (!is_file(ROOT . '/config/config.php')) {
    exit('Il manque config/config.php : copie config/config.example.php sous ce nom et remplis-le.');
}
require ROOT . '/config/config.php';

date_default_timezone_set(APP_TIMEZONE);

// Chargement automatique : la classe App\Models\Product est dans app/Models/Product.php
spl_autoload_register(function (string $classe): void {
    if (!str_starts_with($classe, 'App\\')) {
        return;
    }
    $fichier = ROOT . '/app/' . str_replace('\\', '/', substr($classe, 4)) . '.php';
    if (is_file($fichier)) {
        require $fichier;
    }
});

require ROOT . '/app/helpers.php';

// Erreurs : détaillées en développement, message simple en production.
// Filet de sécurité : même si APP_DEBUG est resté à true, les détails ne s'affichent qu'en local.
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
define('DEBUG', APP_DEBUG && $local);
ini_set('display_errors', DEBUG ? '1' : '0');
error_reporting(E_ALL);
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    if (DEBUG) {
        echo '<pre style="padding:20px;white-space:pre-wrap">' . e((string) $e) . '</pre>';
        return;
    }
    echo 'Une erreur est survenue. Réessaie dans un instant.';
});

// Session sécurisée : cookie inaccessible au JavaScript et limité au site
ini_set('session.use_strict_mode', '1');   // refuse un identifiant de session inventé
ini_set('session.use_only_cookies', '1');
session_name('taboutique');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

// En-têtes de sécurité
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
// La page ne peut être affichée que par notre site, et les formulaires n'envoient que vers notre site
header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
