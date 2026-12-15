<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia\Supabase;

use TripPlanner\Model\Viatge;
use TripPlanner\Persistencia\ViatgeDAO;

final class ViatgeDAOSupabase implements ViatgeDAO
{
    private SupabaseClient $db;

    public function __construct()
    {
        $this->db = SupabaseClient::instancia();
    }

    public function llistaPerUsuari(int $idUsuari, ?string $cerca = null, string $ordre = 'data'): array
    {
        $ordres = [
            'data' => 'data_inici.asc,id_viatge.asc',
            'data_desc' => 'data_inici.desc,id_viatge.asc',
            'titol' => 'titol.asc',
            'pressupost' => 'pressupost.desc',
        ];
        $q = ['id_usuari' => SupabaseClient::eq($idUsuari), 'order' => $ordres[$ordre] ?? $ordres['data']];
        if ($cerca !== null && $cerca !== '') {
            // Es treuen els caràcters reservats de la sintaxi de filtres de PostgREST
            $net = trim(preg_replace('/[*,()"\\\\:.%]/u', ' ', $cerca) ?? '');
            if ($net !== '') {
                $q['or'] = sprintf('(titol.ilike."*%1$s*",desti.ilike."*%1$s*")', $net);
            }
        }
        return array_map([Viatge::class, 'desDeFila'], $this->db->get('v_viatges', $q));
    }

    public function trobaPerId(int $id, int $idUsuari): ?Viatge
    {
        $f = $this->db->get('v_viatges', ['id_viatge' => SupabaseClient::eq($id), 'id_usuari' => SupabaseClient::eq($idUsuari)]);
        return $f ? Viatge::desDeFila($f[0]) : null;
    }

    private function camps(Viatge $v): array
    {
        return [
            'titol' => $v->titol, 'desti' => $v->desti, 'data_inici' => $v->dataInici, 'data_fi' => $v->dataFi,
            'pressupost' => round($v->pressupost, 2), 'descripcio' => $v->descripcio,
        ];
    }

    public function crea(Viatge $v): int
    {
        return (int) $this->db->insereix('viatges', $this->camps($v) + ['id_usuari' => $v->idUsuari])['id_viatge'];
    }

    public function actualitza(Viatge $v): bool
    {
        $this->db->actualitza('viatges', [
            'id_viatge' => SupabaseClient::eq((int) $v->id), 'id_usuari' => SupabaseClient::eq($v->idUsuari),
        ], $this->camps($v));
        return true;
    }

    public function elimina(int $id, int $idUsuari): bool
    {
        return $this->db->elimina('viatges', [
            'id_viatge' => SupabaseClient::eq($id), 'id_usuari' => SupabaseClient::eq($idUsuari),
        ]) > 0;
    }

    public function resumUsuari(int $idUsuari): array
    {
        $r = $this->db->rpc('resum_usuari', ['p_usuari' => $idUsuari]);
        return [
            'viatges' => (int) ($r['viatges'] ?? 0),
            'propers' => (int) ($r['propers'] ?? 0),
            'llocs' => (int) ($r['llocs'] ?? 0),
        ];
    }
}
