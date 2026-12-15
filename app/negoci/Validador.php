<?php
declare(strict_types=1);

namespace TripPlanner\Negoci;

/**
 * Validació amb expressions regulars. Acumula els errors per camp
 * i els llança tots junts perquè l'usuari els vegi d'un cop.
 */
final class Validador
{
    public const RE_NOM = '/^[\p{L}][\p{L}\'’ .-]{1,59}$/u';
    public const RE_EMAIL = '/^[a-z0-9._%+-]{1,64}@[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,24}$/';
    // Mínim 8 caràcters, una lletra i un número
    public const RE_CONTRASENYA = '/^(?=.*\p{L})(?=.*\d).{8,72}$/u';
    public const RE_TITOL = '/^[\p{L}\p{N}][\p{L}\p{N}\'’ .,:;!?¡¿()&\/-]{1,79}$/u';
    public const RE_DATA = '/^\d{4}-\d{2}-\d{2}$/';
    public const RE_IMPORT = '/^\d{1,7}(\.\d{1,2})?$/';
    public const RE_ENTER = '/^\d{1,9}$/';

    private array $errors = [];

    public function requerit(string $camp, string $valor, string $etiqueta): self
    {
        if ($valor === '' && !isset($this->errors[$camp])) {
            $this->errors[$camp] = "$etiqueta és obligatori.";
        }
        return $this;
    }

    public function patro(string $camp, string $valor, string $regex, string $missatge): self
    {
        if ($valor !== '' && !isset($this->errors[$camp]) && !preg_match($regex, $valor)) {
            $this->errors[$camp] = $missatge;
        }
        return $this;
    }

    public function longitudMax(string $camp, string $valor, int $max, string $etiqueta): self
    {
        if (!isset($this->errors[$camp]) && mb_strlen($valor) > $max) {
            $this->errors[$camp] = "$etiqueta pot tenir com a màxim $max caràcters.";
        }
        return $this;
    }

    public function data(string $camp, string $valor, string $etiqueta): self
    {
        if ($valor === '' || isset($this->errors[$camp])) {
            return $this;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        if (!preg_match(self::RE_DATA, $valor) || !$d || $d->format('Y-m-d') !== $valor) {
            $this->errors[$camp] = "$etiqueta no és una data vàlida.";
        }
        return $this;
    }

    public function afegeix(string $camp, string $missatge): self
    {
        if (!isset($this->errors[$camp])) {
            $this->errors[$camp] = $missatge;
        }
        return $this;
    }

    public function teError(string $camp): bool
    {
        return isset($this->errors[$camp]);
    }

    public function comprova(): void
    {
        if ($this->errors) {
            throw ErrorNegoci::validacio($this->errors);
        }
    }
}
