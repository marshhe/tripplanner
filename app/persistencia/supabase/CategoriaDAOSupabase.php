<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia\Supabase;

use TripPlanner\Persistencia\CategoriaDAO;

final class CategoriaDAOSupabase implements CategoriaDAO
{
    public function llista(): array
    {
        $f = SupabaseClient::instancia()->get('categories', ['order' => 'id_categoria.asc']);
        return array_map(static fn(array $c) => [
            'id' => (int) $c['id_categoria'], 'nom' => $c['nom'], 'icona' => $c['icona'],
        ], $f);
    }

    public function existeix(int $id): bool
    {
        return (bool) SupabaseClient::instancia()->get('categories', [
            'id_categoria' => SupabaseClient::eq($id), 'select' => 'id_categoria',
        ]);
    }
}
