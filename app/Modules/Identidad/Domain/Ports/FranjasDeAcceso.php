<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Ports;

/** Las franjas de los roles activos de una persona y el calendario de feriados (ADR-004 §7). */
interface FranjasDeAcceso
{
    /** @return list<list<array{dias: list<int>, desde: string, hasta: string}>|null> una entrada por rol activo */
    public function deLaPersona(int $userId): array;

    public function esFeriado(string $fecha): bool;
}
