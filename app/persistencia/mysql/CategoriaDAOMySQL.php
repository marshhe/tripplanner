<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia\Mysql;

use TripPlanner\Persistencia\CategoriaDAO;
use TripPlanner\Persistencia\Database;

final class CategoriaDAOMySQL implements CategoriaDAO
{
    public function llista(): array
    {
        $files = Database::connexio()
            ->query('SELECT id_categoria, nom, icona FROM categories ORDER BY id_categoria')
            ->fetchAll();
        return array_map(static fn(array $f) => [
            'id' => (int) $f['id_categoria'],
            'nom' => $f['nom'],
            'icona' => $f['icona'],
        ], $files);
    }

    public function existeix(int $id): bool
    {
        $st = Database::connexio()->prepare('SELECT 1 FROM categories WHERE id_categoria = :id');
        $st->execute([':id' => $id]);
        return (bool) $st->fetchColumn();
    }
}
