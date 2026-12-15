<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia;

use PDO;
use PDOException;

/**
 * Connexió única (Singleton) a MySQL amb PDO.
 * Les consultes sempre són preparades i els errors llancen excepcions.
 */
final class Database
{
    private static ?PDO $connexio = null;

    private function __construct()
    {
    }

    public static function connexio(): PDO
    {
        if (self::$connexio === null) {
            $db = config('db');
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $db['host'],
                (int) ($db['port'] ?? 3306),
                $db['nom']
            );
            try {
                self::$connexio = new PDO($dsn, $db['usuari'], $db['contrasenya'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                ]);
            } catch (PDOException $e) {
                // Es registra el detall al log del servidor, però mai s'envia al client
                error_log('[TripPlanner] Error de connexió: ' . $e->getMessage());
                throw new ErrorPersistencia("No s'ha pogut connectar amb la base de dades.");
            }
        }
        return self::$connexio;
    }
}
