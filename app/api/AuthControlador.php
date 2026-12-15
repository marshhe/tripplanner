<?php
declare(strict_types=1);

namespace TripPlanner\Api;

use TripPlanner\Negoci\AuthServei;
use TripPlanner\Seguretat\Csrf;

final class AuthControlador
{
    public function __construct(private AuthServei $auth)
    {
    }

    /** GET /api/sessio: usuari actual + testimoni CSRF + opcions d'autenticació */
    public function sessio(Peticio $p): never
    {
        $u = $this->auth->usuariActual();
        Resposta::ok([
            'usuari' => $u?->aPublic(),
            'csrf' => Csrf::testimoni(),
            'oauth_github' => (string) config('github_oauth.client_id', '') !== ''
                && (string) config('github_oauth.client_secret', '') !== '',
        ]);
    }

    public function registre(Peticio $p): never
    {
        $u = $this->auth->registre($p->cos());
        Resposta::ok(['usuari' => $u->aPublic(), 'csrf' => Csrf::testimoni()], 'Compte creat. Et donem la benvinguda!', 201);
    }

    public function login(Peticio $p): never
    {
        $c = $p->cos();
        $u = $this->auth->login(
            is_string($c['email'] ?? null) ? $c['email'] : '',
            is_string($c['contrasenya'] ?? null) ? $c['contrasenya'] : '',
            $p->ip()
        );
        Resposta::ok(['usuari' => $u->aPublic(), 'csrf' => Csrf::testimoni()], 'Hola de nou, ' . $u->nom . '.');
    }

    public function logout(Peticio $p): never
    {
        $this->auth->logout();
        Resposta::ok(null, 'Has tancat la sessió.');
    }

    public function actualitzaPerfil(Peticio $p): never
    {
        $u = $this->auth->actualitzaNom($this->auth->requereixUsuari(), $p->cos());
        Resposta::ok(['usuari' => $u->aPublic()], 'Perfil desat.');
    }

    public function canviaContrasenya(Peticio $p): never
    {
        $this->auth->canviaContrasenya($this->auth->requereixUsuari(), $p->cos());
        Resposta::ok(['csrf' => Csrf::testimoni()], 'Contrasenya canviada.');
    }

    public function eliminaCompte(Peticio $p): never
    {
        $this->auth->eliminaCompte($this->auth->requereixUsuari(), $p->cos());
        Resposta::ok(null, 'Hem eliminat el teu compte i tots els teus viatges.');
    }
}
