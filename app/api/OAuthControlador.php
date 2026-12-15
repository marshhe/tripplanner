<?php
declare(strict_types=1);

namespace TripPlanner\Api;

use TripPlanner\Negoci\AuthServei;
use TripPlanner\Negoci\ErrorNegoci;

/**
 * Autenticació federada amb OAuth 2.0 (GitHub).
 * Flux: /api/oauth/github -> GitHub -> /api/oauth/github/retorn -> sessió oberta -> SPA
 * El paràmetre 'state' evita atacs CSRF en el retorn.
 */
final class OAuthControlador
{
    public function __construct(private AuthServei $auth)
    {
    }

    /** L'accés amb GitHub només s'ofereix si hi ha client_id i client_secret de veritat */
    public static function configurat(): bool
    {
        $id = (string) config('github_oauth.client_id', '');
        $secret = (string) config('github_oauth.client_secret', '');
        return $id !== '' && $secret !== '' && !str_starts_with($secret, 'POSA_AQUI');
    }

    private function urlRetorn(): string
    {
        return rtrim((string) config('url_base', ''), '/') . '/api/oauth/github/retorn';
    }

    public function inicia(Peticio $p): never
    {
        $clientId = (string) config('github_oauth.client_id', '');
        if (!self::configurat()) {
            $this->tornaASpa('oauth_no_configurat');
        }
        $_SESSION['oauth_state'] = bin2hex(random_bytes(16));
        $url = 'https://github.com/login/oauth/authorize?' . http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $this->urlRetorn(),
            'scope' => 'read:user user:email',
            'state' => $_SESSION['oauth_state'],
            'allow_signup' => 'true',
        ]);
        header('Location: ' . $url, true, 302);
        exit;
    }

    public function retorn(Peticio $p): never
    {
        $state = $p->query['state'] ?? '';
        $codi = $p->query['code'] ?? '';
        $esperat = $_SESSION['oauth_state'] ?? '';
        unset($_SESSION['oauth_state']);
        if (!is_string($state) || !is_string($codi) || $codi === '' || $esperat === '' || !hash_equals($esperat, $state)) {
            $this->tornaASpa('oauth_error');
        }
        try {
            $token = $this->peticio('https://github.com/login/oauth/access_token', [
                'client_id' => config('github_oauth.client_id'),
                'client_secret' => config('github_oauth.client_secret'),
                'code' => $codi,
                'redirect_uri' => $this->urlRetorn(),
            ])['access_token'] ?? null;
            if (!is_string($token)) {
                $this->tornaASpa('oauth_error');
            }
            $perfil = $this->peticio('https://api.github.com/user', null, $token);
            $correus = $this->peticio('https://api.github.com/user/emails', null, $token);
            $email = null;
            foreach ($correus as $c) {
                if (!empty($c['primary']) && !empty($c['verified']) && is_string($c['email'] ?? null)) {
                    $email = $c['email'];
                }
            }
            $this->auth->loginAmbGithub(
                (string) ($perfil['id'] ?? ''),
                $email,
                (string) ($perfil['name'] ?? $perfil['login'] ?? 'Viatger')
            );
            $this->tornaASpa('oauth_ok');
        } catch (ErrorNegoci $e) {
            $this->tornaASpa('oauth_sense_correu');
        } catch (\Throwable $e) {
            error_log('[TripPlanner] OAuth: ' . $e->getMessage());
            $this->tornaASpa('oauth_error');
        }
    }

    private function peticio(string $url, ?array $post, ?string $token = null): array
    {
        $ch = curl_init($url);
        $capcaleres = ['Accept: application/json', 'User-Agent: TripPlanner'];
        if ($token !== null) {
            $capcaleres[] = 'Authorization: Bearer ' . $token;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => $capcaleres,
        ]);
        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $cos = curl_exec($ch);
        $codi = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($cos === false || $codi >= 400) {
            throw new \RuntimeException("GitHub ha respost $codi");
        }
        $dades = json_decode((string) $cos, true);
        return is_array($dades) ? $dades : [];
    }

    private function tornaASpa(string $estat): never
    {
        header('Location: ' . rtrim((string) config('url_base', ''), '/') . '/#/entra?estat=' . rawurlencode($estat), true, 302);
        exit;
    }
}
