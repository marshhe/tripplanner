<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia;

use TripPlanner\Model\Lloc;

/** Contracte d'accés a dades dels llocs a visitar */
interface LlocDAO
{
    /** @return Lloc[] */
    public function llistaPerViatge(int $idViatge): array;
    /** Retorna el lloc només si pertany a un viatge de l'usuari indicat */
    public function trobaPerId(int $idLloc, int $idUsuari): ?Lloc;
    public function seguentOrdre(int $idViatge): int;
    public function crea(Lloc $l): int;
    public function actualitza(Lloc $l): bool;
    public function elimina(int $idLloc): bool;
    /** Assigna l'ordre 1..n segons la llista d'identificadors */
    public function reordena(int $idViatge, array $idsOrdenats): void;
    public function costTotal(int $idViatge, ?int $excloentLloc = null): float;
    /** Nombre de llocs amb data de visita fora de l'interval */
    public function comptaForaDeDates(int $idViatge, string $inici, string $fi): int;
    /** Llocs per categoria de tots els viatges d'un usuari (3 taules) */
    public function estadistiquesPerCategoria(int $idUsuari): array;
}
