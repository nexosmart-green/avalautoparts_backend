<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain;

use Carbon\CarbonImmutable;

/**
 * Horario de acceso por perfil (§5.2, ADR-004 §7). Cada rol tiene `null` (cualquier horario) o una lista de
 * franjas `{dias: [1..7], desde: "HH:MM", hasta: "HH:MM"}` (1 = lunes, 7 = domingo; `desde` incluido, `hasta`
 * no). Con varios roles vale la unión (DN-15): si alguno lo deja entrar a esa hora, entra. Un feriado se
 * trata como domingo (DH-24). Una lista vacía no deja entrar nunca (solo la usa el usuario de prueba e2e).
 */
final class HorarioDeAcceso
{
    public const int DOMINGO = 7;

    /**
     * @param  list<list<array{dias: list<int>, desde: string, hasta: string}>|null>  $franjasPorRol  una entrada por rol activo
     * @param  CarbonImmutable  $momento  en hora de Argentina
     */
    public static function permite(array $franjasPorRol, CarbonImmutable $momento, bool $esFeriado): bool
    {
        if ($franjasPorRol === []) {
            return true;
        }

        $dia = $esFeriado ? self::DOMINGO : $momento->dayOfWeekIso;
        $hora = $momento->format('H:i');

        foreach ($franjasPorRol as $franjas) {
            if ($franjas === null) {
                return true;
            }

            foreach ($franjas as $franja) {
                if (in_array($dia, $franja['dias'], true) && $hora >= $franja['desde'] && $hora < $franja['hasta']) {
                    return true;
                }
            }
        }

        return false;
    }
}
