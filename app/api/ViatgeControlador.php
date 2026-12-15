<?php
declare(strict_types=1);

namespace TripPlanner\Api;

use TripPlanner\Negoci\AuthServei;
use TripPlanner\Negoci\LlocServei;
use TripPlanner\Negoci\ViatgeServei;

final class ViatgeControlador
{
    public function __construct(
        private AuthServei $auth,
        private ViatgeServei $viatges,
        private LlocServei $llocs
    ) {
    }

    public function llista(Peticio $p): never
    {
        $u = $this->auth->requereixUsuari();
        $cerca = is_string($p->query['q'] ?? null) ? $p->query['q'] : null;
        $ordre = is_string($p->query['ordre'] ?? null) ? $p->query['ordre'] : null;
        Resposta::ok($this->viatges->llista($u, $cerca, $ordre));
    }

    public function resum(Peticio $p): never
    {
        Resposta::ok($this->viatges->resum($this->auth->requereixUsuari()));
    }

    public function detall(Peticio $p, int $id): never
    {
        Resposta::ok($this->viatges->detall($this->auth->requereixUsuari(), $id));
    }

    public function crea(Peticio $p): never
    {
        $v = $this->viatges->crea($this->auth->requereixUsuari(), $p->cos());
        Resposta::ok($v, 'Viatge creat.', 201);
    }

    public function actualitza(Peticio $p, int $id): never
    {
        $v = $this->viatges->actualitza($this->auth->requereixUsuari(), $id, $p->cos());
        Resposta::ok($v, 'Canvis desats.');
    }

    public function elimina(Peticio $p, int $id): never
    {
        $this->viatges->elimina($this->auth->requereixUsuari(), $id);
        Resposta::ok(null, 'Viatge eliminat.');
    }

    // ---- Llocs (recurs niat dins del viatge) ----

    public function categories(Peticio $p): never
    {
        $this->auth->requereixUsuari();
        Resposta::ok($this->llocs->categories());
    }

    public function creaLloc(Peticio $p, int $idViatge): never
    {
        $l = $this->llocs->crea($this->auth->requereixUsuari(), $idViatge, $p->cos());
        Resposta::ok($l, 'Lloc afegit a l\'itinerari.', 201);
    }

    public function actualitzaLloc(Peticio $p, int $id): never
    {
        $l = $this->llocs->actualitza($this->auth->requereixUsuari(), $id, $p->cos());
        Resposta::ok($l, 'Lloc desat.');
    }

    public function eliminaLloc(Peticio $p, int $id): never
    {
        $this->llocs->elimina($this->auth->requereixUsuari(), $id);
        Resposta::ok(null, 'Lloc eliminat.');
    }

    public function mouLloc(Peticio $p, int $id): never
    {
        $dir = ($p->cos()['direccio'] ?? '') === 'amunt' ? 'amunt' : 'avall';
        Resposta::ok($this->llocs->mou($this->auth->requereixUsuari(), $id, $dir), 'Ordre actualitzat.');
    }
}
