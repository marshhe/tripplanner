<?php
declare(strict_types=1);

namespace TripPlanner\Negoci;

use TripPlanner\Model\Usuari;
use TripPlanner\Model\Viatge;
use TripPlanner\Persistencia\DAOFactory;
use TripPlanner\Persistencia\LlocDAO;
use TripPlanner\Persistencia\ViatgeDAO;

/**
 * Regles de negoci dels viatges.
 *  R1. La data de fi no pot ser anterior a la d'inici, i un viatge dura com a màxim 365 dies.
 *  R2. El pressupost ha d'estar entre 0 i 1.000.000 €. 0 vol dir "sense límit".
 *  R3. No es pot rebaixar el pressupost per sota del cost previst dels llocs ja afegits.
 *  R4. No es poden canviar les dates si deixen fora algun lloc amb data de visita.
 *  R5. Un usuari només pot veure i modificar els seus propis viatges.
 */
final class ViatgeServei
{
    private ViatgeDAO $viatges;
    private LlocDAO $llocs;

    public function __construct(?ViatgeDAO $viatges = null, ?LlocDAO $llocs = null)
    {
        $this->viatges = $viatges ?? DAOFactory::viatges();
        $this->llocs = $llocs ?? DAOFactory::llocs();
    }

    public function llista(Usuari $u, ?string $cerca, ?string $ordre): array
    {
        $cerca = $cerca !== null ? mb_substr(Sanejador::text($cerca), 0, 60) : null;
        $ordre = in_array($ordre, ['data', 'data_desc', 'titol', 'pressupost'], true) ? $ordre : 'data';
        $llista = $this->viatges->llistaPerUsuari($u->id, $cerca, $ordre);
        return array_map(static fn(Viatge $v) => $v->aArray(), $llista);
    }

    /** R5: el viatge ha d'existir i ser de l'usuari */
    public function obte(Usuari $u, int $id): Viatge
    {
        return $this->viatges->trobaPerId($id, $u->id) ?? throw ErrorNegoci::noTrobat('El viatge');
    }

    public function detall(Usuari $u, int $id): array
    {
        $v = $this->obte($u, $id);
        $llocs = array_map(static fn($l) => $l->aArray(), $this->llocs->llistaPerViatge($id));
        return ['viatge' => $v->aArray(), 'llocs' => $llocs];
    }

    public function crea(Usuari $u, array $dades): array
    {
        $v = $this->desDeFormulari($dades);
        $v->idUsuari = $u->id;
        $id = $this->viatges->crea($v);
        return $this->obte($u, $id)->aArray();
    }

    public function actualitza(Usuari $u, int $id, array $dades): array
    {
        $actual = $this->obte($u, $id);
        $v = $this->desDeFormulari($dades);
        $v->id = $id;
        $v->idUsuari = $u->id;

        $val = new Validador();
        // R3
        if ($v->pressupost > 0 && $v->pressupost + 0.001 < $actual->costPrevist) {
            $val->afegeix('pressupost', sprintf(
                'Els llocs d\'aquest viatge ja sumen %s €. Augmenta el pressupost o posa-hi 0 (sense límit).',
                number_format($actual->costPrevist, 2, ',', '.')
            ));
        }
        // R4
        $fora = $this->llocs->comptaForaDeDates($id, $v->dataInici, $v->dataFi);
        if ($fora > 0) {
            $val->afegeix('data_fi', $fora === 1
                ? 'Hi ha 1 lloc amb una data de visita fora d\'aquestes dates. Canvia-la primer.'
                : "Hi ha $fora llocs amb una data de visita fora d'aquestes dates. Canvia-les primer.");
        }
        $val->comprova();

        $this->viatges->actualitza($v);
        return $this->obte($u, $id)->aArray();
    }

    public function elimina(Usuari $u, int $id): void
    {
        $this->obte($u, $id);
        $this->viatges->elimina($id, $u->id);
    }

    public function resum(Usuari $u): array
    {
        return $this->viatges->resumUsuari($u->id) + [
            'per_categoria' => $this->llocs->estadistiquesPerCategoria($u->id),
        ];
    }

    /** Sanejament + validació (R1, R2) */
    private function desDeFormulari(array $d): Viatge
    {
        $titol = Sanejador::text($d['titol'] ?? '');
        $desti = Sanejador::text($d['desti'] ?? '');
        $inici = Sanejador::text($d['data_inici'] ?? '');
        $fi = Sanejador::text($d['data_fi'] ?? '');
        $pressupost = Sanejador::import($d['pressupost'] ?? '0');
        $descripcio = Sanejador::textLlarg($d['descripcio'] ?? '');
        if ($pressupost === '') {
            $pressupost = '0';
        }

        $v = new Validador();
        $v->requerit('titol', $titol, 'El nom del viatge')
          ->longitudMax('titol', $titol, 80, 'El nom del viatge')
          ->patro('titol', $titol, Validador::RE_TITOL, 'Fes servir entre 2 i 80 caràcters (lletres, números i puntuació bàsica).')
          ->requerit('desti', $desti, 'El destí')
          ->longitudMax('desti', $desti, 80, 'El destí')
          ->patro('desti', $desti, Validador::RE_TITOL, 'Fes servir entre 2 i 80 caràcters.')
          ->requerit('data_inici', $inici, 'La data d\'inici')
          ->data('data_inici', $inici, 'La data d\'inici')
          ->requerit('data_fi', $fi, 'La data de fi')
          ->data('data_fi', $fi, 'La data de fi')
          ->patro('pressupost', $pressupost, Validador::RE_IMPORT, 'Escriu un import en euros, com ara 450 o 450,50.')
          ->longitudMax('descripcio', $descripcio, 500, 'La descripció');

        if (!$v->teError('data_inici') && !$v->teError('data_fi')) {
            $di = new \DateTimeImmutable($inici);
            $df = new \DateTimeImmutable($fi);
            if ($df < $di) {
                $v->afegeix('data_fi', 'La data de fi ha de ser igual o posterior a la d\'inici.');
            } elseif ($di->diff($df)->days > 365) {
                $v->afegeix('data_fi', 'Un viatge pot durar com a màxim 365 dies.');
            }
            if ((int) $di->format('Y') < 2000 || (int) $df->format('Y') > 2100) {
                $v->afegeix('data_inici', 'Les dates han d\'estar entre els anys 2000 i 2100.');
            }
        }
        if (!$v->teError('pressupost') && (float) $pressupost > 1000000) {
            $v->afegeix('pressupost', 'El pressupost màxim és d\'1.000.000 €.');
        }
        $v->comprova();

        $viatge = new Viatge();
        $viatge->titol = $titol;
        $viatge->desti = $desti;
        $viatge->dataInici = $inici;
        $viatge->dataFi = $fi;
        $viatge->pressupost = (float) $pressupost;
        $viatge->descripcio = $descripcio !== '' ? $descripcio : null;
        return $viatge;
    }
}
