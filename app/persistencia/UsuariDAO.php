<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia;

use TripPlanner\Model\Usuari;

/** Contracte d'accés a dades dels usuaris (independent del SGBD) */
interface UsuariDAO
{
    public function trobaPerId(int $id): ?Usuari;
    public function trobaPerEmail(string $email): ?Usuari;
    public function trobaPerGithub(string $githubId): ?Usuari;
    public function crea(Usuari $u): int;
    public function actualitzaNom(int $id, string $nom): void;
    public function actualitzaContrasenya(int $id, string $hash): void;
    public function vinculaGithub(int $id, string $githubId): void;
    public function elimina(int $id): bool;
    /** Usuaris amb el nombre de viatges i llocs (consulta multitaula) */
    public function llistaAmbEstadistiques(): array;
    public function registraIntentFallit(string $email, string $ipHash): void;
    public function comptaIntentsRecents(string $email, string $ipHash, int $minuts): int;
    public function netejaIntents(string $email): void;
}
