<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia\Mysql;

use TripPlanner\Model\Lloc;
use TripPlanner\Persistencia\Database;
use TripPlanner\Persistencia\LlocDAO;

final class LlocDAOMySQL implements LlocDAO
{
    private const BASE = 'SELECT l.id_lloc, l.id_viatge, l.id_categoria, l.nom_lloc, l.adreca, l.ordre_visita,
                                 l.data_visita, l.cost_estimat, l.notes, c.nom AS categoria, c.icona
                            FROM llocs l
                      INNER JOIN categories c ON c.id_categoria = l.id_categoria';

    public function llistaPerViatge(int $idViatge): array
    {
        $st = Database::connexio()->prepare(self::BASE . ' WHERE l.id_viatge = :v ORDER BY l.ordre_visita ASC');
        $st->execute([':v' => $idViatge]);
        return array_map([Lloc::class, 'desDeFila'], $st->fetchAll());
    }

    public function trobaPerId(int $idLloc, int $idUsuari): ?Lloc
    {
        $st = Database::connexio()->prepare(
            self::BASE . ' INNER JOIN viatges v ON v.id_viatge = l.id_viatge
                           WHERE l.id_lloc = :l AND v.id_usuari = :u'
        );
        $st->execute([':l' => $idLloc, ':u' => $idUsuari]);
        $fila = $st->fetch();
        return $fila ? Lloc::desDeFila($fila) : null;
    }

    public function seguentOrdre(int $idViatge): int
    {
        $st = Database::connexio()->prepare('SELECT COALESCE(MAX(ordre_visita), 0) + 1 FROM llocs WHERE id_viatge = :v');
        $st->execute([':v' => $idViatge]);
        return (int) $st->fetchColumn();
    }

    public function crea(Lloc $l): int
    {
        $st = Database::connexio()->prepare(
            'INSERT INTO llocs (id_viatge, id_categoria, nom_lloc, adreca, ordre_visita, data_visita, cost_estimat, notes)
             VALUES (:v, :c, :nom, :adreca, :ordre, :data, :cost, :notes)'
        );
        $st->execute($this->params($l) + [':v' => $l->idViatge, ':ordre' => $l->ordre]);
        return (int) Database::connexio()->lastInsertId();
    }

    public function actualitza(Lloc $l): bool
    {
        $st = Database::connexio()->prepare(
            'UPDATE llocs SET id_categoria = :c, nom_lloc = :nom, adreca = :adreca, data_visita = :data,
                              cost_estimat = :cost, notes = :notes
              WHERE id_lloc = :id'
        );
        $st->execute($this->params($l) + [':id' => $l->id]);
        return true;
    }

    private function params(Lloc $l): array
    {
        return [
            ':c' => $l->idCategoria,
            ':nom' => $l->nom,
            ':adreca' => $l->adreca,
            ':data' => $l->dataVisita,
            ':cost' => number_format($l->costEstimat, 2, '.', ''),
            ':notes' => $l->notes,
        ];
    }

    public function elimina(int $idLloc): bool
    {
        $st = Database::connexio()->prepare('DELETE FROM llocs WHERE id_lloc = :id');
        $st->execute([':id' => $idLloc]);
        return $st->rowCount() > 0;
    }

    public function reordena(int $idViatge, array $idsOrdenats): void
    {
        $pdo = Database::connexio();
        $pdo->beginTransaction();
        try {
            // 1r pas: valors temporals per no trencar la restricció UNIQUE(id_viatge, ordre_visita)
            $pdo->prepare('UPDATE llocs SET ordre_visita = ordre_visita + 10000 WHERE id_viatge = :v')
                ->execute([':v' => $idViatge]);
            $st = $pdo->prepare('UPDATE llocs SET ordre_visita = :o WHERE id_lloc = :id AND id_viatge = :v');
            $ordre = 1;
            foreach ($idsOrdenats as $id) {
                $st->execute([':o' => $ordre++, ':id' => (int) $id, ':v' => $idViatge]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function costTotal(int $idViatge, ?int $excloentLloc = null): float
    {
        $sql = 'SELECT COALESCE(SUM(cost_estimat), 0) FROM llocs WHERE id_viatge = :v';
        $params = [':v' => $idViatge];
        if ($excloentLloc !== null) {
            $sql .= ' AND id_lloc <> :l';
            $params[':l'] = $excloentLloc;
        }
        $st = Database::connexio()->prepare($sql);
        $st->execute($params);
        return (float) $st->fetchColumn();
    }

    public function comptaForaDeDates(int $idViatge, string $inici, string $fi): int
    {
        $st = Database::connexio()->prepare(
            'SELECT COUNT(*) FROM llocs
              WHERE id_viatge = :v AND data_visita IS NOT NULL
                AND (data_visita < :i OR data_visita > :f)'
        );
        $st->execute([':v' => $idViatge, ':i' => $inici, ':f' => $fi]);
        return (int) $st->fetchColumn();
    }

    public function estadistiquesPerCategoria(int $idUsuari): array
    {
        $st = Database::connexio()->prepare(
            'SELECT c.nom AS categoria, c.icona, COUNT(l.id_lloc) AS total
               FROM categories c
         INNER JOIN llocs l ON l.id_categoria = c.id_categoria
         INNER JOIN viatges v ON v.id_viatge = l.id_viatge
              WHERE v.id_usuari = :u
           GROUP BY c.id_categoria, c.nom, c.icona
           ORDER BY total DESC, c.nom ASC'
        );
        $st->execute([':u' => $idUsuari]);
        return array_map(static fn(array $f) => [
            'categoria' => $f['categoria'],
            'icona' => $f['icona'],
            'total' => (int) $f['total'],
        ], $st->fetchAll());
    }
}
