<?php
/**
 * Mise à jour en un clic de la base (articles avec vraies photos + nouvelles tables).
 * Ne marche qu'en local (127.0.0.1) et se supprime toute seule après usage.
 */
declare(strict_types=1);

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Réservé à l\'ordinateur local.');
}
require __DIR__ . '/database/mise-a-jour.php';
header('Content-Type: text/html; charset=utf-8');
try {
    $r = maj_boutique(__DIR__);
    @unlink(__FILE__);
    echo '<p style="font:16px Arial;padding:30px">Mise à jour terminée : ' . $r['articles'] . ' articles, ' . $r['photos']
        . ' photos, ' . $r['vendeurs'] . ' compte(s) vendeur gardé(s).<br>Sauvegarde de l\'ancienne base : database/' . htmlspecialchars($r['sauvegarde'])
        . '<br><br><a href="boutique">Voir la boutique</a></p>';
} catch (Throwable $e) {
    http_response_code(500);
    echo '<p style="font:16px Arial;padding:30px">La mise à jour a échoué : ' . htmlspecialchars($e->getMessage()) . '</p>';
}
