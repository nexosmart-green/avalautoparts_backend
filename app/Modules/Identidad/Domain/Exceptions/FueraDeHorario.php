<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Exceptions;

use RuntimeException;

/** Fuera de su franja el sistema no deja entrar (§5.2). Solo se dice después de validar usuario y contraseña. */
final class FueraDeHorario extends RuntimeException
{
    public const string CODIGO = 'fuera_de_horario';

    public function __construct()
    {
        parent::__construct('No podés entrar en este horario: está fuera de tu horario de acceso. Si lo necesitás, hablalo con tu supervisor.');
    }
}
