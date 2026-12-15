<?php
declare(strict_types=1);

namespace TripPlanner\Api;

use TripPlanner\Negoci\AdminServei;
use TripPlanner\Negoci\AuthServei;

final class AdminControlador
{
    public function __construct(private AuthServei $auth, private AdminServei $admin)
    {
    }

    public function usuaris(Peticio $p): never
    {
        $this->auth->requereixAdmin();
        Resposta::ok($this->admin->usuaris());
    }

    public function eliminaUsuari(Peticio $p, int $id): never
    {
        $this->admin->eliminaUsuari($this->auth->requereixAdmin(), $id);
        Resposta::ok(null, 'Usuari eliminat.');
    }
}
