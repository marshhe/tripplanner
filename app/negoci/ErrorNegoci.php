<?php
declare(strict_types=1);

namespace TripPlanner\Negoci;

/**
 * Error de la capa de negoci amb codi HTTP i, opcionalment, errors per camp.
 * El missatge sempre és apte per mostrar-lo a l'usuari.
 */
class ErrorNegoci extends \RuntimeException
{
    public function __construct(
        string $missatge,
        private int $codiHttp = 422,
        private array $errorsCamps = []
    ) {
        parent::__construct($missatge);
    }

    public function codiHttp(): int
    {
        return $this->codiHttp;
    }

    public function errorsCamps(): array
    {
        return $this->errorsCamps;
    }

    public static function validacio(array $errors): self
    {
        return new self('Revisa els camps marcats.', 422, $errors);
    }

    public static function noTrobat(string $que = 'El recurs'): self
    {
        return new self($que . ' no existeix o no hi tens accés.', 404);
    }

    public static function noAutenticat(): self
    {
        return new self('Cal que iniciïs sessió.', 401);
    }

    public static function prohibit(): self
    {
        return new self('No tens permís per fer aquesta acció.', 403);
    }

    public static function conflicte(string $missatge, array $errors = []): self
    {
        return new self($missatge, 409, $errors);
    }
}
