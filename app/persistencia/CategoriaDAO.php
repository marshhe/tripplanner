<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia;

/** Contracte d'accés al catàleg de categories */
interface CategoriaDAO
{
    public function llista(): array;
    public function existeix(int $id): bool;
}
