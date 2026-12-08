<?php
/**
 * Ta Boutique : point d'entrée unique (front controller).
 * Toutes les pages passent par ce fichier, qui démarre l'application
 * et confie l'adresse demandée au routeur.
 */
declare(strict_types=1);

define('ROOT', __DIR__);

require ROOT . '/app/bootstrap.php';

$router = require ROOT . '/app/routes.php';
$router->dispatch();
