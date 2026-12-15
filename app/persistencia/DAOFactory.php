<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia;

use TripPlanner\Persistencia\Mysql\CategoriaDAOMySQL;
use TripPlanner\Persistencia\Mysql\LlocDAOMySQL;
use TripPlanner\Persistencia\Mysql\UsuariDAOMySQL;
use TripPlanner\Persistencia\Mysql\ViatgeDAOMySQL;
use TripPlanner\Persistencia\Supabase\CategoriaDAOSupabase;
use TripPlanner\Persistencia\Supabase\LlocDAOSupabase;
use TripPlanner\Persistencia\Supabase\UsuariDAOSupabase;
use TripPlanner\Persistencia\Supabase\ViatgeDAOSupabase;

/**
 * Fàbrica de DAO: la capa de negoci no sap quin SGBD hi ha al darrere.
 * Es tria la implementació amb 'persistencia' a config.php.
 */
final class DAOFactory
{
    private static function esSupabase(): bool
    {
        return config('persistencia', 'mysql') === 'supabase';
    }

    public static function usuaris(): UsuariDAO
    {
        return self::esSupabase() ? new UsuariDAOSupabase() : new UsuariDAOMySQL();
    }

    public static function viatges(): ViatgeDAO
    {
        return self::esSupabase() ? new ViatgeDAOSupabase() : new ViatgeDAOMySQL();
    }

    public static function llocs(): LlocDAO
    {
        return self::esSupabase() ? new LlocDAOSupabase() : new LlocDAOMySQL();
    }

    public static function categories(): CategoriaDAO
    {
        return self::esSupabase() ? new CategoriaDAOSupabase() : new CategoriaDAOMySQL();
    }
}
