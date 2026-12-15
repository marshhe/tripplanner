<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia;

use TripPlanner\Model\Viatge;

/** Contracte d'accés a dades dels viatges */
interface ViatgeDAO
{
    /** @return Viatge[] */
    public function llistaPerUsuari(int $idUsuari, ?string $cerca = null, string $ordre = 'data'): array;
    public function trobaPerId(int $id, int $idUsuari): ?Viatge;
    public function crea(Viatge $v): int;
    public function actualitza(Viatge $v): bool;
    public function elimina(int $id, int $idUsuari): bool;
    /** Resum per al tauler: nombre de viatges, propers, llocs i pressupost total */
    public function resumUsuari(int $idUsuari): array;
}
