<?php
declare(strict_types=1);

namespace TripPlanner\Negoci;

use TripPlanner\Model\Lloc;
use TripPlanner\Model\Usuari;
use TripPlanner\Model\Viatge;
use TripPlanner\Persistencia\CategoriaDAO;
use TripPlanner\Persistencia\DAOFactory;
use TripPlanner\Persistencia\LlocDAO;
use TripPlanner\Persistencia\ViatgeDAO;

/**
 * Regles de negoci dels llocs a visitar.
 *  L1. Només es poden afegir llocs a un viatge propi.
 *  L2. La data de visita, si n'hi ha, ha d'estar dins de les dates del viatge.
 *  L3. Si el viatge té pressupost, la suma dels costos dels llocs no el pot superar.
 *  L4. L'ordre de visita és correlatiu (1, 2, 3...) i es manté sense forats en eliminar.
 *  L5. Un viatge pot tenir com a màxim 100 llocs.
 */
final class LlocServei
{
    private const MAX_LLOCS = 100;

    private LlocDAO $llocs;
    private ViatgeDAO $viatges;
    private CategoriaDAO $categories;

    public function __construct(?LlocDAO $llocs = null, ?ViatgeDAO $viatges = null, ?CategoriaDAO $categories = null)
    {
        $this->llocs = $llocs ?? DAOFactory::llocs();
        $this->viatges = $viatges ?? DAOFactory::viatges();
        $this->categories = $categories ?? DAOFactory::categories();
    }

    public function categories(): array
    {
        return $this->categories->llista();
    }

    public function crea(Usuari $u, int $idViatge, array $dades): array
    {
        $viatge = $this->viatgePropi($u, $idViatge); // L1
        if ($viatge->numLlocs >= self::MAX_LLOCS) {   // L5
            throw ErrorNegoci::conflicte('Aquest viatge ja té el màxim de ' . self::MAX_LLOCS . ' llocs.');
        }
        $l = $this->desDeFormulari($dades, $viatge, null);
        $l->idViatge = $idViatge;
        $l->ordre = $this->llocs->seguentOrdre($idViatge); // L4
        $l->id = $this->llocs->crea($l);
        return $this->obte($u, $l->id)->aArray();
    }

    public function actualitza(Usuari $u, int $idLloc, array $dades): array
    {
        $actual = $this->obte($u, $idLloc);
        $viatge = $this->viatgePropi($u, $actual->idViatge);
        $l = $this->desDeFormulari($dades, $viatge, $idLloc);
        $l->id = $idLloc;
        $l->idViatge = $actual->idViatge;
        $l->ordre = $actual->ordre;
        $this->llocs->actualitza($l);
        return $this->obte($u, $idLloc)->aArray();
    }

    public function elimina(Usuari $u, int $idLloc): void
    {
        $l = $this->obte($u, $idLloc);
        $this->llocs->elimina($idLloc);
        // L4: es compacta l'ordre dels llocs restants
        $restants = array_map(static fn(Lloc $x) => $x->id, $this->llocs->llistaPerViatge($l->idViatge));
        if ($restants) {
            $this->llocs->reordena($l->idViatge, $restants);
        }
    }

    /** Mou un lloc una posició amunt o avall dins de l'itinerari */
    public function mou(Usuari $u, int $idLloc, string $direccio): array
    {
        $l = $this->obte($u, $idLloc);
        $ids = array_map(static fn(Lloc $x) => $x->id, $this->llocs->llistaPerViatge($l->idViatge));
        $pos = array_search($idLloc, $ids, true);
        $nova = $direccio === 'amunt' ? $pos - 1 : $pos + 1;
        if ($pos === false || $nova < 0 || $nova >= count($ids)) {
            throw ErrorNegoci::conflicte($direccio === 'amunt'
                ? 'Aquest lloc ja és el primer de l\'itinerari.'
                : 'Aquest lloc ja és l\'últim de l\'itinerari.');
        }
        [$ids[$pos], $ids[$nova]] = [$ids[$nova], $ids[$pos]];
        $this->llocs->reordena($l->idViatge, $ids);
        return array_map(static fn(Lloc $x) => $x->aArray(), $this->llocs->llistaPerViatge($l->idViatge));
    }

    private function obte(Usuari $u, int $idLloc): Lloc
    {
        return $this->llocs->trobaPerId($idLloc, $u->id) ?? throw ErrorNegoci::noTrobat('El lloc');
    }

    private function viatgePropi(Usuari $u, int $idViatge): Viatge
    {
        return $this->viatges->trobaPerId($idViatge, $u->id) ?? throw ErrorNegoci::noTrobat('El viatge');
    }

    private function desDeFormulari(array $d, Viatge $viatge, ?int $idLlocActual): Lloc
    {
        $nom = Sanejador::text($d['nom'] ?? '');
        $adreca = Sanejador::text($d['adreca'] ?? '');
        $categoria = Sanejador::enter($d['id_categoria'] ?? '');
        $data = Sanejador::text($d['data_visita'] ?? '');
        $cost = Sanejador::import($d['cost_estimat'] ?? '0');
        $notes = Sanejador::textLlarg($d['notes'] ?? '');
        if ($cost === '') {
            $cost = '0';
        }

        $v = new Validador();
        $v->requerit('nom', $nom, 'El nom del lloc')
          ->longitudMax('nom', $nom, 80, 'El nom del lloc')
          ->patro('nom', $nom, Validador::RE_TITOL, 'Fes servir entre 2 i 80 caràcters.')
          ->longitudMax('adreca', $adreca, 160, 'L\'adreça')
          ->requerit('id_categoria', $categoria, 'La categoria')
          ->patro('id_categoria', $categoria, Validador::RE_ENTER, 'Tria una categoria de la llista.')
          ->data('data_visita', $data, 'La data de visita')
          ->patro('cost_estimat', $cost, Validador::RE_IMPORT, 'Escriu un import en euros, com ara 18 o 18,50.')
          ->longitudMax('notes', $notes, 300, 'Les notes');

        if (!$v->teError('id_categoria') && !$this->categories->existeix((int) $categoria)) {
            $v->afegeix('id_categoria', 'Tria una categoria de la llista.');
        }
        // L2
        if ($data !== '' && !$v->teError('data_visita') && ($data < $viatge->dataInici || $data > $viatge->dataFi)) {
            $v->afegeix('data_visita', sprintf(
                'Ha d\'estar entre el %s i el %s, les dates del viatge.',
                (new \DateTimeImmutable($viatge->dataInici))->format('d/m/Y'),
                (new \DateTimeImmutable($viatge->dataFi))->format('d/m/Y')
            ));
        }
        // L3
        if (!$v->teError('cost_estimat') && $viatge->pressupost > 0) {
            $altres = $this->llocs->costTotal($viatge->id, $idLlocActual);
            $disponible = $viatge->pressupost - $altres;
            if ((float) $cost > $disponible + 0.001) {
                $v->afegeix('cost_estimat', sprintf(
                    'Supera el pressupost del viatge. Et queden %s € disponibles.',
                    number_format(max(0, $disponible), 2, ',', '.')
                ));
            }
        }
        $v->comprova();

        $l = new Lloc();
        $l->nom = $nom;
        $l->adreca = $adreca !== '' ? $adreca : null;
        $l->idCategoria = (int) $categoria;
        $l->dataVisita = $data !== '' ? $data : null;
        $l->costEstimat = (float) $cost;
        $l->notes = $notes !== '' ? $notes : null;
        return $l;
    }
}
