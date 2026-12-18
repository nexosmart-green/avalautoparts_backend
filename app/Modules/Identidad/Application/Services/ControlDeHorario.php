<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Services;

use App\Modules\Identidad\Domain\HorarioDeAcceso;
use App\Modules\Identidad\Domain\Ports\FranjasDeAcceso;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;

/** ¿Esta persona puede estar dentro del sistema ahora? Al entrar y en cada request (ADR-004 §7). */
final readonly class ControlDeHorario
{
    public function __construct(private FranjasDeAcceso $franjas) {}

    public function dentroDeHorario(int $userId, ?CarbonImmutable $momento = null): bool
    {
        $ahora = ($momento ?? CarbonImmutable::now())->setTimezone(CalendarioHabil::ZONA_HORARIA);

        return HorarioDeAcceso::permite($this->franjas->deLaPersona($userId), $ahora, $this->franjas->esFeriado($ahora->toDateString()));
    }
}
