<?php
declare(strict_types=1);

namespace TripPlanner\Api;

/** Respostes JSON homogènies: { ok, dades?, missatge?, error?, errors? } */
final class Resposta
{
    public static function json(int $codi, array $cos): never
    {
        http_response_code($codi);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($cos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        exit;
    }

    public static function ok(mixed $dades = null, ?string $missatge = null, int $codi = 200): never
    {
        $cos = ['ok' => true];
        if ($dades !== null) {
            $cos['dades'] = $dades;
        }
        if ($missatge !== null) {
            $cos['missatge'] = $missatge;
        }
        self::json($codi, $cos);
    }

    public static function error(int $codi, string $missatge, array $errors = []): never
    {
        $cos = ['ok' => false, 'error' => $missatge];
        if ($errors) {
            $cos['errors'] = $errors;
        }
        self::json($codi, $cos);
    }
}
