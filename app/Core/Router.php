<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Routeur : associe une adresse (ex. "produit/12") à une méthode de contrôleur.
 * Les parties entre accolades, comme {id}, sont transmises à la méthode.
 */
final class Router
{
    private array $routes = [];

    public function get(string $chemin, array $action): self
    {
        return $this->add('GET', $chemin, $action);
    }

    public function post(string $chemin, array $action): self
    {
        return $this->add('POST', $chemin, $action);
    }

    private function add(string $methode, string $chemin, array $action): self
    {
        $chemin = trim($chemin, '/');
        // {id} n'accepte que des chiffres, {slug} lettres, chiffres et tirets
        $motif = preg_replace(['/\{id\}/', '/\{(\w+)\}/'], ['(\d+)', '([A-Za-z0-9_-]+)'], $chemin);
        preg_match_all('/\{(\w+)\}/', $chemin, $noms);
        $this->routes[$methode][] = ['motif' => '#^' . $motif . '$#', 'action' => $action, 'noms' => $noms[1]];
        return $this;
    }

    public function dispatch(): void
    {
        $methode = $_SERVER['REQUEST_METHOD'] === 'POST' ? 'POST' : 'GET';
        $chemin = trim((string) ($_GET['url'] ?? ''), '/');

        foreach ($this->routes[$methode] ?? [] as $route) {
            if (preg_match($route['motif'], $chemin, $morceaux)) {
                array_shift($morceaux);
                [$classe, $fonction] = $route['action'];
                $controleur = new $classe();
                // Seuls les {id} deviennent des nombres : un {slug} comme « 123 » reste un texte
                $valeurs = [];
                foreach ($morceaux as $i => $m) {
                    $valeurs[] = ($route['noms'][$i] ?? '') === 'id' ? (int) $m : $m;
                }
                $controleur->$fonction(...$valeurs);
                return;
            }
        }

        http_response_code(404);
        (new \App\Controllers\PageController())->notFound();
    }
}
