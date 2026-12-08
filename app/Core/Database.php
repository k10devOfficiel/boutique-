<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Accès à la base de données avec PDO.
 * Toutes les requêtes passent par des requêtes préparées (contre les injections SQL).
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (PDOException $e) {
                // Jamais le détail à l'écran : il peut contenir le mot de passe
                error_log('Connexion BDD impossible : ' . $e->getMessage());
                http_response_code(503);
                exit('La boutique est momentanément indisponible. Vérifie que WampServer est démarré et que la base "' . DB_NAME . '" a bien été importée.');
            }
        }
        return self::$pdo;
    }

    /** Exécute une requête préparée et renvoie le résultat. */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $req = self::pdo()->prepare($sql);
        // array_values : les valeurs doivent être numérotées 0, 1, 2... pour les "?"
        $req->execute(array_values($params));
        return $req;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return self::query($sql, $params)->fetch() ?: null;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $v = self::query($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Insère une ligne et renvoie son identifiant. */
    public static function insert(string $table, array $donnees): int
    {
        $colonnes = array_keys($donnees);
        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $colonnes) . ') VALUES ('
            . implode(', ', array_fill(0, count($colonnes), '?')) . ')';
        self::query($sql, array_values($donnees));
        return (int) self::pdo()->lastInsertId();
    }

    /** Met à jour une ligne par son id. */
    public static function update(string $table, int $id, array $donnees): void
    {
        $sets = implode(', ', array_map(fn($c) => $c . ' = ?', array_keys($donnees)));
        self::query('UPDATE ' . $table . ' SET ' . $sets . ' WHERE id = ?', [...array_values($donnees), $id]);
    }

    /** Exécute plusieurs requêtes en bloc : tout réussit, ou rien n'est enregistré. */
    public static function transaction(callable $travail): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $resultat = $travail();
            $pdo->commit();
            return $resultat;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** "?, ?, ?" pour une clause IN avec n valeurs. */
    public static function marks(int $n): string
    {
        return implode(',', array_fill(0, max(1, $n), '?'));
    }
}
