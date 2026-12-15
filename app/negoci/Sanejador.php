<?php
declare(strict_types=1);

namespace TripPlanner\Negoci;

/**
 * Sanejament de les dades d'entrada abans de validar-les.
 * (L'escapament de sortida per evitar XSS es fa a la capa de presentació.)
 */
final class Sanejador
{
    /** Text d'una línia: sense etiquetes, sense caràcters de control i espais normalitzats */
    public static function text(mixed $valor): string
    {
        $t = is_scalar($valor) ? (string) $valor : '';
        $t = strip_tags($t);
        $t = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $t) ?? '';
        $t = preg_replace('/\s+/u', ' ', $t) ?? '';
        return trim($t);
    }

    /** Text de diverses línies (notes, descripció): conserva els salts de línia */
    public static function textLlarg(mixed $valor): string
    {
        $t = is_scalar($valor) ? (string) $valor : '';
        $t = strip_tags($t);
        $t = str_replace(["\r\n", "\r"], "\n", $t);
        $t = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', ' ', $t) ?? '';
        $t = preg_replace("/\n{3,}/", "\n\n", $t) ?? '';
        return trim($t);
    }

    /** Nom de persona: primera lletra de cada paraula en majúscula */
    public static function nom(mixed $valor): string
    {
        return mb_convert_case(mb_strtolower(self::text($valor)), MB_CASE_TITLE, 'UTF-8');
    }

    /** Correu: sempre en minúscules */
    public static function email(mixed $valor): string
    {
        return mb_strtolower(self::text($valor));
    }

    /** Import: accepta coma o punt decimal */
    public static function import(mixed $valor): string
    {
        $t = str_replace([' ', '€'], '', self::text($valor));
        return str_replace(',', '.', $t);
    }

    public static function enter(mixed $valor): string
    {
        return self::text($valor);
    }
}
