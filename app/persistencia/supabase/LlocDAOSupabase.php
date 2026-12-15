<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia\Supabase;

use TripPlanner\Model\Lloc;
use TripPlanner\Persistencia\LlocDAO;

final class LlocDAOSupabase implements LlocDAO
{
    private SupabaseClient $db;

    public function __construct()
    {
        $this->db = SupabaseClient::instancia();
    }

    public function llistaPerViatge(int $idViatge): array
    {
        $f = $this->db->get('v_llocs', ['id_viatge' => SupabaseClient::eq($idViatge), 'order' => 'ordre_visita.asc']);
        return array_map([Lloc::class, 'desDeFila'], $f);
    }

    public function trobaPerId(int $idLloc, int $idUsuari): ?Lloc
    {
        $f = $this->db->get('v_llocs', ['id_lloc' => SupabaseClient::eq($idLloc), 'id_usuari' => SupabaseClient::eq($idUsuari)]);
        return $f ? Lloc::desDeFila($f[0]) : null;
    }

    public function seguentOrdre(int $idViatge): int
    {
        $f = $this->db->get('llocs', [
            'id_viatge' => SupabaseClient::eq($idViatge), 'select' => 'ordre_visita',
            'order' => 'ordre_visita.desc', 'limit' => 1,
        ]);
        return ($f ? (int) $f[0]['ordre_visita'] : 0) + 1;
    }

    private function camps(Lloc $l): array
    {
        return [
            'id_categoria' => $l->idCategoria, 'nom_lloc' => $l->nom, 'adreca' => $l->adreca,
            'data_visita' => $l->dataVisita, 'cost_estimat' => round($l->costEstimat, 2), 'notes' => $l->notes,
        ];
    }

    public function crea(Lloc $l): int
    {
        $f = $this->db->insereix('llocs', $this->camps($l) + ['id_viatge' => $l->idViatge, 'ordre_visita' => $l->ordre]);
        return (int) $f['id_lloc'];
    }

    public function actualitza(Lloc $l): bool
    {
        $this->db->actualitza('llocs', ['id_lloc' => SupabaseClient::eq((int) $l->id)], $this->camps($l));
        return true;
    }

    public function elimina(int $idLloc): bool
    {
        return $this->db->elimina('llocs', ['id_lloc' => SupabaseClient::eq($idLloc)]) > 0;
    }

    public function reordena(int $idViatge, array $idsOrdenats): void
    {
        $this->db->rpc('reordena_llocs', ['p_viatge' => $idViatge, 'p_ids' => array_map('intval', array_values($idsOrdenats))]);
    }

    public function costTotal(int $idViatge, ?int $excloentLloc = null): float
    {
        $q = ['id_viatge' => SupabaseClient::eq($idViatge), 'select' => 'cost_estimat'];
        if ($excloentLloc !== null) {
            $q['id_lloc'] = 'neq.' . $excloentLloc;
        }
        return array_sum(array_map(static fn($f) => (float) $f['cost_estimat'], $this->db->get('llocs', $q)));
    }

    public function comptaForaDeDates(int $idViatge, string $inici, string $fi): int
    {
        return count($this->db->get('llocs', [
            'id_viatge' => SupabaseClient::eq($idViatge),
            'select' => 'id_lloc',
            'or' => sprintf('(data_visita.lt.%s,data_visita.gt.%s)', $inici, $fi),
        ]));
    }

    public function estadistiquesPerCategoria(int $idUsuari): array
    {
        $f = $this->db->rpc('estadistiques_categoria', ['p_usuari' => $idUsuari]);
        return array_map(static fn(array $x) => [
            'categoria' => $x['categoria'], 'icona' => $x['icona'], 'total' => (int) $x['total'],
        ], is_array($f) ? $f : []);
    }
}
