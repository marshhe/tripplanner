<?php
/**
 * TripPlanner · Arrencada de l'aplicació
 *
 * Carrega la configuració, registra l'autocàrrega de classes,
 * configura la sessió de manera segura i fixa les capçaleres de seguretat.
 */
declare(strict_types=1);

define('APP_DIR', __DIR__);

// ---------------------------------------------------------------------
// Configuració
// ---------------------------------------------------------------------
$fitxerConfig = APP_DIR . '/config/config.php';
if (!is_file($fitxerConfig)) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => "L'aplicació encara no està configurada."]);
    exit;
}
$GLOBALS['TP_CONFIG'] = require $fitxerConfig;

// Credencials OAuth opcionals en un fitxer a part (tampoc es versiona)
$fitxerOAuth = APP_DIR . '/config/oauth.php';
if (is_file($fitxerOAuth)) {
    $GLOBALS['TP_CONFIG']['github_oauth'] = array_merge(
        $GLOBALS['TP_CONFIG']['github_oauth'] ?? [],
        (array) require $fitxerOAuth
    );
}

function config(string $clau, $perDefecte = null)
{
    $valor = $GLOBALS['TP_CONFIG'];
    foreach (explode('.', $clau) as $part) {
        if (!is_array($valor) || !array_key_exists($part, $valor)) {
            return $perDefecte;
        }
        $valor = $valor[$part];
    }
    return $valor;
}

// ---------------------------------------------------------------------
// Errors: mai es mostren detalls tècnics a l'usuari
// ---------------------------------------------------------------------
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// ---------------------------------------------------------------------
// Autocàrrega de classes (espai de noms TripPlanner\ => app/)
// ---------------------------------------------------------------------
spl_autoload_register(function (string $classe): void {
    $prefix = 'TripPlanner\\';
    if (strncmp($classe, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relatiu = str_replace('\\', '/', substr($classe, strlen($prefix)));
    $parts = explode('/', $relatiu);
    $nomClasse = array_pop($parts);
    $ruta = APP_DIR . '/' . strtolower(implode('/', $parts)) . ($parts ? '/' : '') . $nomClasse . '.php';
    if (is_file($ruta)) {
        require $ruta;
    }
});

// ---------------------------------------------------------------------
// Sessió segura
// ---------------------------------------------------------------------
$esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('TPSESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $esHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Caducitat per inactivitat (2 hores)
$ara = time();
if (isset($_SESSION['ultima_activitat']) && ($ara - $_SESSION['ultima_activitat']) > 7200) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['ultima_activitat'] = $ara;

// ---------------------------------------------------------------------
// Capçaleres de seguretat
// ---------------------------------------------------------------------
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
