<?php
declare(strict_types=1);

namespace TripPlanner\Negoci;

use TripPlanner\Model\Usuari;
use TripPlanner\Persistencia\DAOFactory;
use TripPlanner\Persistencia\UsuariDAO;

/**
 * Autenticació (qui ets) i autorització (què pots fer).
 * - Usuari/contrasenya amb hash bcrypt (password_hash)
 * - Recordatori de l'autenticació amb sessió PHP
 * - Limitació d'intents fallits per evitar atacs de força bruta
 */
final class AuthServei
{
    private const MAX_INTENTS = 5;
    private const FINESTRA_MINUTS = 15;
    /** Hash fals: es comprova igualment quan l'usuari no existeix perquè el temps de resposta no ho reveli */
    private const HASH_FALS = '$2y$10$kh2mMCWuWbEaL2CRWPxGDu0JdKE9jz81hJvvqZv3ZlqeZOGvaaV1q';

    private UsuariDAO $usuaris;

    public function __construct(?UsuariDAO $usuaris = null)
    {
        $this->usuaris = $usuaris ?? DAOFactory::usuaris();
    }

    // ------------------------------------------------------------------
    // Registre
    // ------------------------------------------------------------------
    public function registre(array $dades): Usuari
    {
        $nom = Sanejador::nom($dades['nom'] ?? '');
        $email = Sanejador::email($dades['email'] ?? '');
        $contrasenya = is_string($dades['contrasenya'] ?? null) ? $dades['contrasenya'] : '';
        $confirmacio = is_string($dades['confirmacio'] ?? null) ? $dades['confirmacio'] : '';

        $v = new Validador();
        $v->requerit('nom', $nom, 'El nom')
          ->patro('nom', $nom, Validador::RE_NOM, 'El nom ha de tenir entre 2 i 60 lletres.')
          ->requerit('email', $email, 'El correu')
          ->longitudMax('email', $email, 120, 'El correu')
          ->patro('email', $email, Validador::RE_EMAIL, 'Escriu un correu vàlid, com ara nom@exemple.cat.')
          ->requerit('contrasenya', $contrasenya, 'La contrasenya')
          ->patro('contrasenya', $contrasenya, Validador::RE_CONTRASENYA, 'Ha de tenir almenys 8 caràcters, amb lletres i números.');
        if ($contrasenya !== $confirmacio) {
            $v->afegeix('confirmacio', 'Les contrasenyes no coincideixen.');
        }
        $v->comprova();

        if ($this->usuaris->trobaPerEmail($email) !== null) {
            throw ErrorNegoci::conflicte('Ja hi ha un compte amb aquest correu.', [
                'email' => 'Ja hi ha un compte amb aquest correu. Prova d\'iniciar sessió.',
            ]);
        }

        $u = new Usuari();
        $u->nom = $nom;
        $u->email = $email;
        $u->contrasenya = password_hash($contrasenya, PASSWORD_DEFAULT);
        $u->id = $this->usuaris->crea($u);
        $u = $this->usuaris->trobaPerId($u->id) ?? $u;
        $this->obreSessio($u);
        return $u;
    }

    // ------------------------------------------------------------------
    // Inici i tancament de sessió
    // ------------------------------------------------------------------
    public function login(string $emailEntrat, string $contrasenya, string $ip): Usuari
    {
        $email = Sanejador::email($emailEntrat);
        $v = new Validador();
        $v->requerit('email', $email, 'El correu')
          ->patro('email', $email, Validador::RE_EMAIL, 'Escriu un correu vàlid.')
          ->requerit('contrasenya', $contrasenya, 'La contrasenya');
        $v->comprova();

        $ipHash = hash('sha256', $ip);
        if ($this->usuaris->comptaIntentsRecents($email, $ipHash, self::FINESTRA_MINUTS) >= self::MAX_INTENTS) {
            throw new ErrorNegoci(
                'Massa intents fallits. Torna-ho a provar d\'aquí a ' . self::FINESTRA_MINUTS . ' minuts.',
                429
            );
        }

        $u = $this->usuaris->trobaPerEmail($email);
        $correcta = password_verify($contrasenya, $u?->contrasenya ?? self::HASH_FALS);

        if ($u === null || $u->contrasenya === null || !$correcta) {
            $this->usuaris->registraIntentFallit($email, $ipHash);
            throw new ErrorNegoci('El correu o la contrasenya no són correctes.', 401);
        }

        if (password_needs_rehash($u->contrasenya, PASSWORD_DEFAULT)) {
            $this->usuaris->actualitzaContrasenya($u->id, password_hash($contrasenya, PASSWORD_DEFAULT));
        }
        $this->usuaris->netejaIntents($email);
        $this->obreSessio($u);
        return $u;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $p['path'],
                'secure' => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }

    public function obreSessio(Usuari $u): void
    {
        // Nou identificador de sessió: evita la fixació de sessió
        session_regenerate_id(true);
        $_SESSION['id_usuari'] = $u->id;
        $_SESSION['rol'] = $u->rol;
        unset($_SESSION['csrf']);
    }

    // ------------------------------------------------------------------
    // Autorització
    // ------------------------------------------------------------------
    public function usuariActual(): ?Usuari
    {
        $id = $_SESSION['id_usuari'] ?? null;
        if (!is_int($id)) {
            return null;
        }
        $u = $this->usuaris->trobaPerId($id);
        if ($u === null) {
            // L'usuari ja no existeix (p. ex. l'ha eliminat un administrador)
            $_SESSION = [];
        }
        return $u;
    }

    public function requereixUsuari(): Usuari
    {
        return $this->usuariActual() ?? throw ErrorNegoci::noAutenticat();
    }

    public function requereixAdmin(): Usuari
    {
        $u = $this->requereixUsuari();
        if (!$u->esAdmin()) {
            throw ErrorNegoci::prohibit();
        }
        return $u;
    }

    // ------------------------------------------------------------------
    // Perfil
    // ------------------------------------------------------------------
    public function actualitzaNom(Usuari $u, array $dades): Usuari
    {
        $nom = Sanejador::nom($dades['nom'] ?? '');
        (new Validador())
            ->requerit('nom', $nom, 'El nom')
            ->patro('nom', $nom, Validador::RE_NOM, 'El nom ha de tenir entre 2 i 60 lletres.')
            ->comprova();
        $this->usuaris->actualitzaNom($u->id, $nom);
        return $this->usuaris->trobaPerId($u->id) ?? $u;
    }

    public function canviaContrasenya(Usuari $u, array $dades): void
    {
        $actual = is_string($dades['actual'] ?? null) ? $dades['actual'] : '';
        $nova = is_string($dades['nova'] ?? null) ? $dades['nova'] : '';
        $confirmacio = is_string($dades['confirmacio'] ?? null) ? $dades['confirmacio'] : '';

        $v = new Validador();
        if ($u->contrasenya !== null) {
            $v->requerit('actual', $actual, 'La contrasenya actual');
            if ($actual !== '' && !password_verify($actual, $u->contrasenya)) {
                $v->afegeix('actual', 'La contrasenya actual no és correcta.');
            }
        }
        $v->requerit('nova', $nova, 'La contrasenya nova')
          ->patro('nova', $nova, Validador::RE_CONTRASENYA, 'Ha de tenir almenys 8 caràcters, amb lletres i números.');
        if ($nova !== $confirmacio) {
            $v->afegeix('confirmacio', 'Les contrasenyes no coincideixen.');
        }
        $v->comprova();

        $this->usuaris->actualitzaContrasenya($u->id, password_hash($nova, PASSWORD_DEFAULT));
        session_regenerate_id(true);
    }

    public function eliminaCompte(Usuari $u, array $dades): void
    {
        $confirmacio = Sanejador::email($dades['confirmacio'] ?? '');
        if ($confirmacio !== $u->email) {
            throw ErrorNegoci::validacio(['confirmacio' => 'Escriu el teu correu exactament per confirmar-ho.']);
        }
        if ($u->esAdmin()) {
            throw ErrorNegoci::conflicte('Un compte d\'administració no es pot eliminar des del perfil.');
        }
        $this->usuaris->elimina($u->id);
        $this->logout();
    }

    // ------------------------------------------------------------------
    // OAuth (GitHub)
    // ------------------------------------------------------------------
    public function loginAmbGithub(string $githubId, ?string $email, string $nom): Usuari
    {
        $u = $this->usuaris->trobaPerGithub($githubId);
        if ($u === null && $email !== null) {
            $email = Sanejador::email($email);
            $u = $this->usuaris->trobaPerEmail($email);
            if ($u !== null) {
                // Compte existent amb el mateix correu verificat: s'hi vincula GitHub
                $this->usuaris->vinculaGithub($u->id, $githubId);
            }
        }
        if ($u === null) {
            if ($email === null || !preg_match(Validador::RE_EMAIL, Sanejador::email($email))) {
                throw new ErrorNegoci('GitHub no ens ha donat cap correu verificat. Fes-lo públic o registra\'t amb correu i contrasenya.', 422);
            }
            $u = new Usuari();
            $nomNet = Sanejador::nom($nom);
            $u->nom = preg_match(Validador::RE_NOM, $nomNet) ? $nomNet : 'Viatger';
            $u->email = Sanejador::email($email);
            $u->githubId = $githubId;
            $u->id = $this->usuaris->crea($u);
        }
        $u = $this->usuaris->trobaPerId($u->id) ?? $u;
        $this->obreSessio($u);
        return $u;
    }
}
