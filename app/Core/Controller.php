<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Contrôleur de base : afficher une vue, vérifier un formulaire, rediriger.
 */
abstract class Controller
{
    /** Affiche une vue dans une mise en page (layout). */
    protected function view(string $vue, array $donnees = [], string $layout = 'shop'): void
    {
        echo View::render($vue, $donnees, $layout);
    }

    /** Refuse tout ce qui n'est pas un formulaire POST avec un jeton CSRF valide. */
    protected function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        Csrf::verify();
    }

    protected function input(string $cle, string $defaut = ''): string
    {
        $v = $_POST[$cle] ?? $_GET[$cle] ?? $defaut;
        return is_string($v) ? trim($v) : $defaut;
    }

    protected function inputInt(string $cle, int $defaut = 0): int
    {
        $v = $_POST[$cle] ?? $_GET[$cle] ?? null;
        return is_numeric($v) ? (int) $v : $defaut;
    }

    protected function back(string $defaut): never
    {
        $retour = $_SERVER['HTTP_REFERER'] ?? '';
        // On ne revient que vers une page de ce site
        $hote = parse_url($retour, PHP_URL_HOST);
        redirect($retour !== '' && $hote === ($_SERVER['HTTP_HOST'] ?? '') ? $retour : $defaut);
    }

    protected function json(array $donnees, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
