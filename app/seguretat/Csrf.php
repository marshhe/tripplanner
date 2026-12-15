<?php
declare(strict_types=1);

namespace TripPlanner\Seguretat;

/**
 * Protecció CSRF: testimoni aleatori per sessió que el client envia
 * a la capçalera X-CSRF-Token en totes les peticions que modifiquen dades.
 */
final class Csrf
{
    public static function testimoni(): string
    {
        if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function esValid(?string $rebut): bool
    {
        return is_string($rebut)
            && isset($_SESSION['csrf'])
            && is_string($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $rebut);
    }
}
