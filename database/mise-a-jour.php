<?php
/**
 * Mise à jour de la base de démonstration, à lancer UNE fois depuis le navigateur :
 *   http://localhost/ta-boutique/database/mise-a-jour.php  (bloqué par .htaccess, voir maj-boutique.php à la racine)
 *
 * 1. Sauvegarde toute la base actuelle dans database/sauvegarde-AAAAMMJJ-HHMMSS.sql
 * 2. Garde ton compte vendeur et tes paramètres (nom de la boutique, WhatsApp...)
 * 3. Réinstalle la structure et les articles de démonstration (database/installation.sql)
 * 4. Remet ton compte vendeur et tes paramètres
 */
declare(strict_types=1);

function maj_boutique(string $racine): array
{
    require_once $racine . '/config/config.php';
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // 1. Sauvegarde complète
    $sql = "-- Sauvegarde de " . DB_NAME . " du " . date('d/m/Y H:i') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n";
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $sql .= "\n" . $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1] . ";\n";
        foreach ($pdo->query("SELECT * FROM `$table`") as $ligne) {
            $valeurs = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $ligne);
            $sql .= "INSERT INTO `$table` (`" . implode('`,`', array_keys($ligne)) . '`) VALUES (' . implode(',', $valeurs) . ");\n";
        }
    }
    $fichierSauvegarde = $racine . '/database/sauvegarde-' . date('Ymd-His') . '.sql';
    file_put_contents($fichierSauvegarde, $sql . "SET FOREIGN_KEY_CHECKS = 1;\n");

    // 2. On garde le compte vendeur et les paramètres
    $garder = fn(string $t) => in_array($t, $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN), true)
        ? $pdo->query("SELECT * FROM `$t`")->fetchAll() : [];
    $users = $garder('users');
    $settings = $garder('settings');

    // 3. Réinstallation (même nom de base que dans config.php)
    $installation = (string) file_get_contents($racine . '/database/installation.sql');
    $installation = str_replace('ta_boutique', DB_NAME, $installation);
    $pdo->exec($installation);
    $pdo->exec('USE `' . DB_NAME . '`');

    // 4. Restauration
    foreach ($settings as $s) {
        $pdo->prepare('INSERT INTO settings (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)')->execute([$s['cle'], $s['valeur']]);
    }
    $colonnes = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($users as $u) {
        $u = array_intersect_key($u, array_flip($colonnes));
        $pdo->prepare('INSERT INTO users (`' . implode('`,`', array_keys($u)) . '`) VALUES (' . implode(',', array_fill(0, count($u), '?')) . ')')->execute(array_values($u));
    }
    // Les anciennes images de statut ne correspondent plus
    foreach (glob($racine . '/uploads/statuts/*.jpg') ?: [] as $f) {
        @unlink($f);
    }

    return [
        'sauvegarde' => basename($fichierSauvegarde),
        'articles' => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
        'photos' => (int) $pdo->query('SELECT COUNT(*) FROM product_images')->fetchColumn(),
        'vendeurs' => count($users),
    ];
}
