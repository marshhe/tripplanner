<?php
/**
 * TripPlanner · API REST (capa de negoci exposada per HTTP)
 *
 * Totes les peticions /api/* arriben aquí (vegeu .htaccess).
 * La capa de presentació (SPA) només parla amb el servidor a través d'aquesta API.
 */
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use TripPlanner\Api\AdminControlador;
use TripPlanner\Api\AuthControlador;
use TripPlanner\Api\Encaminador;
use TripPlanner\Api\OAuthControlador;
use TripPlanner\Api\Peticio;
use TripPlanner\Api\Resposta;
use TripPlanner\Api\ViatgeControlador;
use TripPlanner\Negoci\AdminServei;
use TripPlanner\Negoci\AuthServei;
use TripPlanner\Negoci\ErrorNegoci;
use TripPlanner\Negoci\LlocServei;
use TripPlanner\Negoci\ViatgeServei;
use TripPlanner\Persistencia\ErrorPersistencia;
use TripPlanner\Seguretat\Csrf;

header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");

try {
    $peticio = new Peticio();

    // Protecció CSRF a totes les peticions que modifiquen dades
    if ($peticio->modificaDades() && !Csrf::esValid($peticio->capcalera('X-CSRF-Token'))) {
        Resposta::error(419, 'La sessió ha caducat. Torna a carregar la pàgina.');
    }

    $auth = new AuthServei();
    $authC = new AuthControlador($auth);
    $viatgesC = new ViatgeControlador($auth, new ViatgeServei(), new LlocServei());
    $adminC = new AdminControlador($auth, new AdminServei());
    $oauthC = new OAuthControlador($auth);

    $r = new Encaminador();
    // Estat del servei (comprova la connexió amb la base de dades sense exposar-ne detalls)
    $r->afegeix('GET', '/salut', function (): never {
        \TripPlanner\Persistencia\DAOFactory::categories()->llista();
        Resposta::ok(['servei' => 'ok', 'base_de_dades' => 'ok', 'persistencia' => config('persistencia', 'mysql')]);
    });
    // Sessió i autenticació
    $r->afegeix('GET', '/sessio', [$authC, 'sessio']);
    $r->afegeix('POST', '/auth/registre', [$authC, 'registre']);
    $r->afegeix('POST', '/auth/login', [$authC, 'login']);
    $r->afegeix('POST', '/auth/logout', [$authC, 'logout']);
    $r->afegeix('GET', '/oauth/github', [$oauthC, 'inicia']);
    $r->afegeix('GET', '/oauth/github/retorn', [$oauthC, 'retorn']);
    // Perfil
    $r->afegeix('PUT', '/perfil', [$authC, 'actualitzaPerfil']);
    $r->afegeix('PUT', '/perfil/contrasenya', [$authC, 'canviaContrasenya']);
    $r->afegeix('DELETE', '/perfil', [$authC, 'eliminaCompte']);
    // Viatges
    $r->afegeix('GET', '/resum', [$viatgesC, 'resum']);
    $r->afegeix('GET', '/viatges', [$viatgesC, 'llista']);
    $r->afegeix('POST', '/viatges', [$viatgesC, 'crea']);
    $r->afegeix('GET', '/viatges/{id}', [$viatgesC, 'detall']);
    $r->afegeix('PUT', '/viatges/{id}', [$viatgesC, 'actualitza']);
    $r->afegeix('DELETE', '/viatges/{id}', [$viatgesC, 'elimina']);
    // Llocs
    $r->afegeix('GET', '/categories', [$viatgesC, 'categories']);
    $r->afegeix('POST', '/viatges/{id}/llocs', [$viatgesC, 'creaLloc']);
    $r->afegeix('PUT', '/llocs/{id}', [$viatgesC, 'actualitzaLloc']);
    $r->afegeix('DELETE', '/llocs/{id}', [$viatgesC, 'eliminaLloc']);
    $r->afegeix('PATCH', '/llocs/{id}/ordre', [$viatgesC, 'mouLloc']);
    // Administració
    $r->afegeix('GET', '/admin/usuaris', [$adminC, 'usuaris']);
    $r->afegeix('DELETE', '/admin/usuaris/{id}', [$adminC, 'eliminaUsuari']);

    $r->despatxa($peticio);
} catch (ErrorNegoci $e) {
    Resposta::error($e->codiHttp(), $e->getMessage(), $e->errorsCamps());
} catch (ErrorPersistencia $e) {
    Resposta::error(503, $e->getMessage() . ' Torna-ho a provar d\'aquí a una estona.');
} catch (\PDOException $e) {
    // Mai es mostra l'error SQL: es registra al servidor
    error_log('[TripPlanner] SQL: ' . $e->getMessage());
    $codi = $e->errorInfo[1] ?? 0;
    if ($codi === 1062) {
        Resposta::error(409, 'Aquest registre ja existeix.');
    }
    if ($codi === 3819 || $codi === 4025) {
        Resposta::error(422, 'Les dades no compleixen les restriccions de la base de dades.');
    }
    Resposta::error(500, 'No s\'ha pogut completar l\'operació. Torna-ho a provar.');
} catch (\Throwable $e) {
    error_log('[TripPlanner] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Resposta::error(500, 'Hi ha hagut un error inesperat. Torna-ho a provar.');
}
