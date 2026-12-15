<?php
declare(strict_types=1);

namespace TripPlanner\Persistencia\Supabase;

use TripPlanner\Model\Usuari;
use TripPlanner\Persistencia\UsuariDAO;

final class UsuariDAOSupabase implements UsuariDAO
{
    private SupabaseClient $db;

    public function __construct()
    {
        $this->db = SupabaseClient::instancia();
    }

    private function una(string $camp, string|int $valor): ?Usuari
    {
        $f = $this->db->get('usuaris', [$camp => SupabaseClient::eq($valor), 'limit' => 1]);
        return $f ? Usuari::desDeFila($f[0]) : null;
    }

    public function trobaPerId(int $id): ?Usuari { return $this->una('id_usuari', $id); }
    public function trobaPerEmail(string $email): ?Usuari { return $this->una('email', $email); }
    public function trobaPerGithub(string $githubId): ?Usuari { return $this->una('github_id', $githubId); }

    public function crea(Usuari $u): int
    {
        $f = $this->db->insereix('usuaris', [
            'nom' => $u->nom, 'email' => $u->email, 'contrasenya' => $u->contrasenya,
            'github_id' => $u->githubId, 'rol' => $u->rol,
        ]);
        return (int) $f['id_usuari'];
    }

    public function actualitzaNom(int $id, string $nom): void
    {
        $this->db->actualitza('usuaris', ['id_usuari' => SupabaseClient::eq($id)], ['nom' => $nom]);
    }

    public function actualitzaContrasenya(int $id, string $hash): void
    {
        $this->db->actualitza('usuaris', ['id_usuari' => SupabaseClient::eq($id)], ['contrasenya' => $hash]);
    }

    public function vinculaGithub(int $id, string $githubId): void
    {
        $this->db->actualitza('usuaris', ['id_usuari' => SupabaseClient::eq($id)], ['github_id' => $githubId]);
    }

    public function elimina(int $id): bool
    {
        return $this->db->elimina('usuaris', ['id_usuari' => SupabaseClient::eq($id)]) > 0;
    }

    public function llistaAmbEstadistiques(): array
    {
        $files = $this->db->get('v_usuaris_estadistiques', ['order' => 'data_registre.desc']);
        return array_map(static fn(array $f) => [
            'id' => (int) $f['id_usuari'], 'nom' => $f['nom'], 'email' => $f['email'], 'rol' => $f['rol'],
            'data_registre' => str_replace('T', ' ', substr((string) $f['data_registre'], 0, 19)),
            'num_viatges' => (int) $f['num_viatges'], 'num_llocs' => (int) $f['num_llocs'],
        ], $files);
    }

    public function registraIntentFallit(string $email, string $ipHash): void
    {
        $this->db->insereix('intents_login', ['email' => $email, 'ip_hash' => $ipHash]);
    }

    public function comptaIntentsRecents(string $email, string $ipHash, int $minuts): int
    {
        return (int) $this->db->rpc('compta_intents', ['p_email' => $email, 'p_ip' => $ipHash, 'p_minuts' => $minuts]);
    }

    public function netejaIntents(string $email): void
    {
        $this->db->elimina('intents_login', ['email' => SupabaseClient::eq($email)]);
    }
}
