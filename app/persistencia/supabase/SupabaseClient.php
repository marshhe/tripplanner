<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia\Supabase;

use TripPlanner\Persistencia\ErrorPersistencia;

/**
 * Client mínim de l'API REST de Supabase (PostgREST).
 * S'executa NOMÉS al servidor: la clau secreta mai arriba al navegador.
 */
final class SupabaseClient
{
    private static ?self $instancia = null;
    private string $url;
    private string $clau;

    private function __construct()
    {
        $this->url = rtrim((string) config('supabase.url', ''), '/') . '/rest/v1/';
        $this->clau = (string) config('supabase.clau_servei', '');
    }

    public static function instancia(): self
    {
        return self::$instancia ??= new self();
    }

    /** Valor per a un filtre de PostgREST, p. ex. eq('a') => 'eq.a' */
    public static function eq(string|int $valor): string
    {
        return 'eq.' . $valor;
    }

    public function get(string $recurs, array $query = []): array
    {
        return $this->peticio('GET', $recurs, $query);
    }

    public function insereix(string $recurs, array $fila): array
    {
        $r = $this->peticio('POST', $recurs, [], $fila, ['Prefer: return=representation']);
        return $r[0] ?? [];
    }

    public function actualitza(string $recurs, array $filtres, array $canvis): int
    {
        return count($this->peticio('PATCH', $recurs, $filtres, $canvis, ['Prefer: return=representation']));
    }

    public function elimina(string $recurs, array $filtres): int
    {
        return count($this->peticio('DELETE', $recurs, $filtres, null, ['Prefer: return=representation']));
    }

    public function rpc(string $funcio, array $params): mixed
    {
        return $this->peticio('POST', 'rpc/' . $funcio, [], $params, [], true);
    }

    private function peticio(string $metode, string $recurs, array $query, ?array $cos = null, array $extra = [], bool $cru = false): mixed
    {
        if ($this->clau === '' || $this->url === '/rest/v1/') {
            throw new ErrorPersistencia('La connexió amb Supabase no està configurada.');
        }
        $url = $this->url . $recurs . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
        $capcaleres = array_merge([
            'apikey: ' . $this->clau,
            'Accept: application/json',
            'Content-Type: application/json',
        ], $extra);
        // Claus antigues (JWT service_role) també van a Authorization
        if (str_starts_with($this->clau, 'eyJ')) {
            $capcaleres[] = 'Authorization: Bearer ' . $this->clau;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $metode,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $capcaleres,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
        ]);
        if ($cos !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($cos, JSON_UNESCAPED_UNICODE));
        }
        $resposta = curl_exec($ch);
        $codi = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errorXarxa = curl_error($ch);
        curl_close($ch);

        if ($resposta === false) {
            error_log('[TripPlanner] Supabase xarxa: ' . $errorXarxa);
            throw new ErrorPersistencia("No s'ha pogut connectar amb la base de dades.");
        }
        $dades = $resposta === '' ? null : json_decode((string) $resposta, true);
        if ($codi >= 400) {
            error_log('[TripPlanner] Supabase ' . $codi . ': ' . substr((string) $resposta, 0, 500));
            $codiPg = is_array($dades) ? ($dades['code'] ?? '') : '';
            // Es tradueixen els errors de restriccions a excepcions equivalents a les de PDO
            $e = new \PDOException('Supabase ' . $codi . ' ' . $codiPg);
            $e->errorInfo = ['', match ($codiPg) { '23505' => 1062, '23514', '23502' => 3819, default => 0 }];
            throw $e;
        }
        if ($cru) {
            return $dades;
        }
        return is_array($dades) ? $dades : [];
    }
}
