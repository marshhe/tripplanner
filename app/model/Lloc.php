<?php
declare(strict_types=1);

namespace TripPlanner\Model;

/** Entitat Lloc a visitar */
final class Lloc
{
    public ?int $id = null;
    public int $idViatge = 0;
    public int $idCategoria = 0;
    public string $nom = '';
    public ?string $adreca = null;
    public int $ordre = 1;
    public ?string $dataVisita = null;
    public float $costEstimat = 0.0;
    public ?string $notes = null;
    // Camp relacionat (JOIN amb categories)
    public string $categoria = '';
    public string $iconaCategoria = 'pin';

    public static function desDeFila(array $f): self
    {
        $l = new self();
        $l->id = isset($f['id_lloc']) ? (int) $f['id_lloc'] : null;
        $l->idViatge = (int) ($f['id_viatge'] ?? 0);
        $l->idCategoria = (int) ($f['id_categoria'] ?? 0);
        $l->nom = (string) ($f['nom_lloc'] ?? '');
        $l->adreca = $f['adreca'] ?? null;
        $l->ordre = (int) ($f['ordre_visita'] ?? 1);
        $l->dataVisita = $f['data_visita'] ?? null;
        $l->costEstimat = (float) ($f['cost_estimat'] ?? 0);
        $l->notes = $f['notes'] ?? null;
        $l->categoria = (string) ($f['categoria'] ?? '');
        $l->iconaCategoria = (string) ($f['icona'] ?? 'pin');
        return $l;
    }

    public function aArray(): array
    {
        return [
            'id' => $this->id,
            'id_viatge' => $this->idViatge,
            'id_categoria' => $this->idCategoria,
            'categoria' => $this->categoria,
            'icona' => $this->iconaCategoria,
            'nom' => $this->nom,
            'adreca' => $this->adreca,
            'ordre' => $this->ordre,
            'data_visita' => $this->dataVisita,
            'cost_estimat' => round($this->costEstimat, 2),
            'notes' => $this->notes,
        ];
    }
}
