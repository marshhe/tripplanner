<?php
declare(strict_types=1);

namespace TripPlanner\Api;

/** Encaminador mínim per a l'API REST: mètode + patró de ruta => controlador */
final class Encaminador
{
    private array $rutes = [];

    public function afegeix(string $metode, string $patro, callable $accio): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $patro) . '$#';
        $this->rutes[] = [$metode, $regex, $accio];
    }

    public function despatxa(Peticio $p): never
    {
        $rutaExisteix = false;
        foreach ($this->rutes as [$metode, $regex, $accio]) {
            if (preg_match($regex, $p->ruta, $m)) {
                $rutaExisteix = true;
                if ($metode === $p->metode) {
                    $params = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
                    $accio($p, ...array_values($params));
                    Resposta::ok();
                }
            }
        }
        if ($rutaExisteix) {
            header('Allow: GET, POST, PUT, PATCH, DELETE');
            Resposta::error(405, 'Mètode no permès en aquesta ruta.');
        }
        Resposta::error(404, 'Aquesta ruta de l\'API no existeix.');
    }
}
