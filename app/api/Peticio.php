<?php
declare(strict_types=1);

namespace TripPlanner\Api;

/** Encapsula la petició HTTP rebuda */
final class Peticio
{
    public string $metode;
    public string $ruta;
    public array $query;
    private ?array $cos = null;

    public function __construct()
    {
        $this->metode = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->query = $_GET;
        $ruta = $_GET['ruta'] ?? null;
        if (!is_string($ruta)) {
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $pos = strpos($uri, '/api/');
            $ruta = $pos !== false ? substr($uri, $pos + 4) : '/';
        }
        $this->ruta = '/' . trim($ruta, '/');
    }

    /** Cos JSON de la petició (o formulari clàssic com a alternativa) */
    public function cos(): array
    {
        if ($this->cos === null) {
            $tipus = $_SERVER['CONTENT_TYPE'] ?? '';
            if (stripos($tipus, 'application/json') !== false) {
                $cru = file_get_contents('php://input', false, null, 0, 65536) ?: '';
                $dades = json_decode($cru, true);
                $this->cos = is_array($dades) ? $dades : [];
            } else {
                $this->cos = $_POST;
            }
        }
        return $this->cos;
    }

    public function capcalera(string $nom): ?string
    {
        $clau = 'HTTP_' . strtoupper(str_replace('-', '_', $nom));
        return isset($_SERVER[$clau]) && is_string($_SERVER[$clau]) ? $_SERVER[$clau] : null;
    }

    public function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function modificaDades(): bool
    {
        return in_array($this->metode, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }
}
