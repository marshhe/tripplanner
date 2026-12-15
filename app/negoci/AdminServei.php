<?php
declare(strict_types=1);

namespace TripPlanner\Negoci;

use TripPlanner\Model\Usuari;
use TripPlanner\Persistencia\DAOFactory;
use TripPlanner\Persistencia\UsuariDAO;

/**
 * Funcions d'administració (només rol 'admin').
 *  A1. Un administrador no es pot eliminar a si mateix.
 *  A2. No es pot eliminar cap altre administrador.
 */
final class AdminServei
{
    private UsuariDAO $usuaris;

    public function __construct(?UsuariDAO $usuaris = null)
    {
        $this->usuaris = $usuaris ?? DAOFactory::usuaris();
    }

    public function usuaris(): array
    {
        return $this->usuaris->llistaAmbEstadistiques();
    }

    public function eliminaUsuari(Usuari $admin, int $id): void
    {
        if ($id === $admin->id) {
            throw ErrorNegoci::conflicte('No pots eliminar el teu propi compte des d\'aquí.');
        }
        $u = $this->usuaris->trobaPerId($id) ?? throw ErrorNegoci::noTrobat('L\'usuari');
        if ($u->esAdmin()) {
            throw ErrorNegoci::conflicte('No es pot eliminar un compte d\'administració.');
        }
        $this->usuaris->elimina($id);
    }
}
