<?php
// Encaminador per al servidor de desenvolupament de PHP (php -S), equivalent al .htaccess
$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(app|database|tests|docs)(/|$)#', $ruta) || preg_match('#/\.#', $ruta)) {
    http_response_code(403);
    exit('Prohibit');
}
if (preg_match('#^/api/(.*)$#', $ruta, $m)) {
    $_GET['ruta'] = $m[1];
    require __DIR__ . '/../api/index.php';
    return true;
}
return false; // fitxers estàtics
