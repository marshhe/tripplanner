<?php
declare(strict_types=1);

namespace TripPlanner\Model;

/** Entitat Usuari */
final class Usuari
{
    public ?int $id = null;
    public string $nom = '';
    public string $email = '';
    public ?string $contrasenya = null; // hash
    public ?string $githubId = null;
    public string $rol = 'usuari';
    public ?string $dataRegistre = null;

    public static function desDeFila(array $f): self
    {
        $u = new self();
        $u->id = isset($f['id_usuari']) ? (int) $f['id_usuari'] : null;
        $u->nom = (string) ($f['nom'] ?? '');
        $u->email = (string) ($f['email'] ?? '');
        $u->contrasenya = $f['contrasenya'] ?? null;
        $u->githubId = $f['github_id'] ?? null;
        $u->rol = (string) ($f['rol'] ?? 'usuari');
        $u->dataRegistre = $f['data_registre'] ?? null;
        return $u;
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    /** Dades públiques: mai inclou el hash de la contrasenya */
    public function aPublic(): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'email' => $this->email,
            'rol' => $this->rol,
            'te_contrasenya' => $this->contrasenya !== null,
            'github' => $this->githubId !== null,
            'data_registre' => $this->dataRegistre,
        ];
    }
}
