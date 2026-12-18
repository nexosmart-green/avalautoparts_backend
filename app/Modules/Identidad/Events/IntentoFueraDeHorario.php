<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Events;

/**
 * Alguien con usuario y contraseña correctos intentó entrar fuera de su horario (§5.2): se rompió una
 * restricción, así que se avisa a quienes eligió el cliente. Todo lo demás queda solo en el registro.
 */
final readonly class IntentoFueraDeHorario
{
    public function __construct(
        public int $userId,
        public string $userUuid,
        public string $nombre,
        public string $momento,
        public ?string $ip,
    ) {}
}
