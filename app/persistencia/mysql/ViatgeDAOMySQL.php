<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia\Mysql;

use TripPlanner\Model\Viatge;
use TripPlanner\Persistencia\Database;
use TripPlanner\Persistencia\ViatgeDAO;

final class ViatgeDAOMySQL implements ViatgeDAO
{
    /** Consulta base: viatge + agregats dels seus llocs (JOIN) */
    private const BASE = 'SELECT v.id_viatge, v.id_usuari, v.titol, v.desti, v.data_inici, v.data_fi,
                                 v.pressupost, v.descripcio, v.data_creacio,
                                 COUNT(l.id_lloc) AS num_llocs,
                                 COALESCE(SUM(l.cost_estimat), 0) AS cost_previst
                            FROM viatges v
                       LEFT JOIN llocs l ON l.id_viatge = v.id_viatge';
    private const GRUP = ' GROUP BY v.id_viatge, v.id_usuari, v.titol, v.desti, v.data_inici, v.data_fi,
                                    v.pressupost, v.descripcio, v.data_creacio';

    public function llistaPerUsuari(int $idUsuari, ?string $cerca = null, string $ordre = 'data'): array
    {
        $sql = self::BASE . ' WHERE v.id_usuari = :u';
        $params = [':u' => $idUsuari];
        if ($cerca !== null && $cerca !== '') {
            $sql .= ' AND (v.titol LIKE :c1 OR v.desti LIKE :c2)';
            $patro = '%' . addcslashes($cerca, '%_\\') . '%';
            $params[':c1'] = $patro;
            $params[':c2'] = $patro;
        }
        $sql .= self::GRUP;
        // L'ordre ve d'una llista blanca, mai directament de l'usuari
        $ordres = [
            'data' => 'v.data_inici ASC',
            'data_desc' => 'v.data_inici DESC',
            'titol' => 'v.titol ASC',
            'pressupost' => 'v.pressupost DESC',
        ];
        $sql .= ' ORDER BY ' . ($ordres[$ordre] ?? $ordres['data']) . ', v.id_viatge ASC';
        $st = Database::connexio()->prepare($sql);
        $st->execute($params);
        return array_map([Viatge::class, 'desDeFila'], $st->fetchAll());
    }

    public function trobaPerId(int $id, int $idUsuari): ?Viatge
    {
        $st = Database::connexio()->prepare(self::BASE . ' WHERE v.id_viatge = :id AND v.id_usuari = :u' . self::GRUP);
        $st->execute([':id' => $id, ':u' => $idUsuari]);
        $fila = $st->fetch();
        return $fila ? Viatge::desDeFila($fila) : null;
    }

    public function crea(Viatge $v): int
    {
        $st = Database::connexio()->prepare(
            'INSERT INTO viatges (id_usuari, titol, desti, data_inici, data_fi, pressupost, descripcio)
             VALUES (:u, :titol, :desti, :inici, :fi, :pressupost, :descripcio)'
        );
        $st->execute([
            ':u' => $v->idUsuari,
            ':titol' => $v->titol,
            ':desti' => $v->desti,
            ':inici' => $v->dataInici,
            ':fi' => $v->dataFi,
            ':pressupost' => number_format($v->pressupost, 2, '.', ''),
            ':descripcio' => $v->descripcio,
        ]);
        return (int) Database::connexio()->lastInsertId();
    }

    public function actualitza(Viatge $v): bool
    {
        $st = Database::connexio()->prepare(
            'UPDATE viatges
                SET titol = :titol, desti = :desti, data_inici = :inici, data_fi = :fi,
                    pressupost = :pressupost, descripcio = :descripcio
              WHERE id_viatge = :id AND id_usuari = :u'
        );
        $st->execute([
            ':titol' => $v->titol,
            ':desti' => $v->desti,
            ':inici' => $v->dataInici,
            ':fi' => $v->dataFi,
            ':pressupost' => number_format($v->pressupost, 2, '.', ''),
            ':descripcio' => $v->descripcio,
            ':id' => $v->id,
            ':u' => $v->idUsuari,
        ]);
        return true;
    }

    public function elimina(int $id, int $idUsuari): bool
    {
        // ON DELETE CASCADE elimina també els llocs del viatge
        $st = Database::connexio()->prepare('DELETE FROM viatges WHERE id_viatge = :id AND id_usuari = :u');
        $st->execute([':id' => $id, ':u' => $idUsuari]);
        return $st->rowCount() > 0;
    }

    public function resumUsuari(int $idUsuari): array
    {
        $st = Database::connexio()->prepare(
            'SELECT COUNT(DISTINCT v.id_viatge) AS viatges,
                    COUNT(DISTINCT CASE WHEN v.data_fi >= CURDATE() THEN v.id_viatge END) AS propers,
                    COUNT(l.id_lloc) AS llocs
               FROM viatges v
          LEFT JOIN llocs l ON l.id_viatge = v.id_viatge
              WHERE v.id_usuari = :u'
        );
        $st->execute([':u' => $idUsuari]);
        $f = $st->fetch() ?: [];
        return [
            'viatges' => (int) ($f['viatges'] ?? 0),
            'propers' => (int) ($f['propers'] ?? 0),
            'llocs' => (int) ($f['llocs'] ?? 0),
        ];
    }
}
