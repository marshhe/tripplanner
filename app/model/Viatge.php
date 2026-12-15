<?php
declare(strict_types=1);

namespace TripPlanner\Model;

/** Entitat Viatge */
final class Viatge
{
    public ?int $id = null;
    public int $idUsuari = 0;
    public string $titol = '';
    public string $desti = '';
    public string $dataInici = '';
    public string $dataFi = '';
    public float $pressupost = 0.0;
    public ?string $descripcio = null;
    public ?string $dataCreacio = null;
    // Camps calculats (consultes amb JOIN)
    public int $numLlocs = 0;
    public float $costPrevist = 0.0;

    public static function desDeFila(array $f): self
    {
        $v = new self();
        $v->id = isset($f['id_viatge']) ? (int) $f['id_viatge'] : null;
        $v->idUsuari = (int) ($f['id_usuari'] ?? 0);
        $v->titol = (string) ($f['titol'] ?? '');
        $v->desti = (string) ($f['desti'] ?? '');
        $v->dataInici = (string) ($f['data_inici'] ?? '');
        $v->dataFi = (string) ($f['data_fi'] ?? '');
        $v->pressupost = (float) ($f['pressupost'] ?? 0);
        $v->descripcio = $f['descripcio'] ?? null;
        $v->dataCreacio = $f['data_creacio'] ?? null;
        $v->numLlocs = (int) ($f['num_llocs'] ?? 0);
        $v->costPrevist = (float) ($f['cost_previst'] ?? 0);
        return $v;
    }

    public function aArray(): array
    {
        return [
            'id' => $this->id,
            'titol' => $this->titol,
            'desti' => $this->desti,
            'data_inici' => $this->dataInici,
            'data_fi' => $this->dataFi,
            'pressupost' => round($this->pressupost, 2),
            'descripcio' => $this->descripcio,
            'num_llocs' => $this->numLlocs,
            'cost_previst' => round($this->costPrevist, 2),
            'dies' => $this->dies(),
        ];
    }

    public function dies(): int
    {
        if ($this->dataInici === '' || $this->dataFi === '') {
            return 0;
        }
        $i = new \DateTimeImmutable($this->dataInici);
        $f = new \DateTimeImmutable($this->dataFi);
        return (int) $i->diff($f)->days + 1;
    }
}
