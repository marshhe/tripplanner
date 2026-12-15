<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia\Mysql;

use TripPlanner\Model\Usuari;
use TripPlanner\Persistencia\Database;
use TripPlanner\Persistencia\UsuariDAO;

final class UsuariDAOMySQL implements UsuariDAO
{
    private const CAMPS = 'id_usuari, nom, email, contrasenya, github_id, rol, data_registre';

    private function una(string $sql, array $params): ?Usuari
    {
        $st = Database::connexio()->prepare($sql);
        $st->execute($params);
        $fila = $st->fetch();
        return $fila ? Usuari::desDeFila($fila) : null;
    }

    public function trobaPerId(int $id): ?Usuari
    {
        return $this->una('SELECT ' . self::CAMPS . ' FROM usuaris WHERE id_usuari = :id', [':id' => $id]);
    }

    public function trobaPerEmail(string $email): ?Usuari
    {
        return $this->una('SELECT ' . self::CAMPS . ' FROM usuaris WHERE email = :email', [':email' => $email]);
    }

    public function trobaPerGithub(string $githubId): ?Usuari
    {
        return $this->una('SELECT ' . self::CAMPS . ' FROM usuaris WHERE github_id = :g', [':g' => $githubId]);
    }

    public function crea(Usuari $u): int
    {
        $st = Database::connexio()->prepare(
            'INSERT INTO usuaris (nom, email, contrasenya, github_id, rol)
             VALUES (:nom, :email, :contrasenya, :github, :rol)'
        );
        $st->execute([
            ':nom' => $u->nom,
            ':email' => $u->email,
            ':contrasenya' => $u->contrasenya,
            ':github' => $u->githubId,
            ':rol' => $u->rol,
        ]);
        return (int) Database::connexio()->lastInsertId();
    }

    public function actualitzaNom(int $id, string $nom): void
    {
        $st = Database::connexio()->prepare('UPDATE usuaris SET nom = :nom WHERE id_usuari = :id');
        $st->execute([':nom' => $nom, ':id' => $id]);
    }

    public function actualitzaContrasenya(int $id, string $hash): void
    {
        $st = Database::connexio()->prepare('UPDATE usuaris SET contrasenya = :h WHERE id_usuari = :id');
        $st->execute([':h' => $hash, ':id' => $id]);
    }

    public function vinculaGithub(int $id, string $githubId): void
    {
        $st = Database::connexio()->prepare('UPDATE usuaris SET github_id = :g WHERE id_usuari = :id');
        $st->execute([':g' => $githubId, ':id' => $id]);
    }

    public function elimina(int $id): bool
    {
        // ON DELETE CASCADE elimina també els seus viatges i llocs
        $st = Database::connexio()->prepare('DELETE FROM usuaris WHERE id_usuari = :id');
        $st->execute([':id' => $id]);
        return $st->rowCount() > 0;
    }

    public function llistaAmbEstadistiques(): array
    {
        $sql = 'SELECT u.id_usuari, u.nom, u.email, u.rol, u.data_registre,
                       COUNT(DISTINCT v.id_viatge) AS num_viatges,
                       COUNT(l.id_lloc) AS num_llocs
                  FROM usuaris u
             LEFT JOIN viatges v ON v.id_usuari = u.id_usuari
             LEFT JOIN llocs l ON l.id_viatge = v.id_viatge
              GROUP BY u.id_usuari, u.nom, u.email, u.rol, u.data_registre
              ORDER BY u.data_registre DESC';
        $files = Database::connexio()->query($sql)->fetchAll();
        return array_map(static fn(array $f) => [
            'id' => (int) $f['id_usuari'],
            'nom' => $f['nom'],
            'email' => $f['email'],
            'rol' => $f['rol'],
            'data_registre' => $f['data_registre'],
            'num_viatges' => (int) $f['num_viatges'],
            'num_llocs' => (int) $f['num_llocs'],
        ], $files);
    }

    public function registraIntentFallit(string $email, string $ipHash): void
    {
        $st = Database::connexio()->prepare('INSERT INTO intents_login (email, ip_hash) VALUES (:e, :ip)');
        $st->execute([':e' => $email, ':ip' => $ipHash]);
    }

    public function comptaIntentsRecents(string $email, string $ipHash, int $minuts): int
    {
        $st = Database::connexio()->prepare(
            'SELECT COUNT(*) FROM intents_login
              WHERE (email = :e OR ip_hash = :ip)
                AND data_intent > (NOW() - INTERVAL :m MINUTE)'
        );
        $st->execute([':e' => $email, ':ip' => $ipHash, ':m' => $minuts]);
        return (int) $st->fetchColumn();
    }

    public function netejaIntents(string $email): void
    {
        $pdo = Database::connexio();
        $pdo->prepare('DELETE FROM intents_login WHERE email = :e')->execute([':e' => $email]);
        // Neteja d'intents antics perquè la taula no creixi
        $pdo->exec('DELETE FROM intents_login WHERE data_intent < (NOW() - INTERVAL 1 DAY)');
    }
}
