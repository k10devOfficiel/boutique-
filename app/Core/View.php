<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Moteur de vues : un fichier PHP de app/Views est rendu, puis placé
 * dans une mise en page (app/Views/layouts/...).
 */
final class View
{
    public static function render(string $vue, array $donnees = [], ?string $layout = 'shop'): string
    {
        $contenu = self::fichier($vue, $donnees);
        if ($layout === null) {
            return $contenu;
        }
        return self::fichier('layouts/' . $layout, $donnees + ['contenu' => $contenu]);
    }

    /** Morceau de vue réutilisable (carte produit, pagination...). */
    public static function partial(string $vue, array $donnees = []): string
    {
        return self::fichier('partials/' . $vue, $donnees);
    }

    private static function fichier(string $vue, array $donnees): string
    {
        $chemin = ROOT . '/app/Views/' . $vue . '.php';
        if (!is_file($chemin)) {
            throw new \RuntimeException('Vue introuvable : ' . $vue);
        }
        extract($donnees, EXTR_SKIP);
        ob_start();
        require $chemin;
        return (string) ob_get_clean();
    }
}
