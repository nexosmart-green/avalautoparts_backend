<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\DestinatariosDeAvisos;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Modules\Identidad\Events\IntentoFueraDeHorario;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;

/**
 * Avisa el intento a quienes eligió el cliente (`avisos/suscripciones/fuera_de_horario`). Mientras nadie lo
 * configure, le llega a los administradores generales: el intento nunca pasa sin aviso.
 * Uno por persona por día: varios intentos seguidos no llenan la bandeja (quedan todos en el registro).
 */
final readonly class AvisarIntentoFueraDeHorario
{
    public const string TIPO = 'fuera_de_horario';

    public function __construct(
        private Avisador $avisador,
        private DestinatariosDeAvisos $destinatarios,
        private DirectorioDePersonas $directorio,
    ) {}

    public function handle(IntentoFueraDeHorario $intento): void
    {
        $personas = $this->destinatarios->personasPara(self::TIPO)
            ?: $this->directorio->conPermiso(IdentidadPermiso::AdministrarTodo->value);
        $personas = array_values(array_diff($personas, [$intento->userId]));

        if ($personas === []) {
            return;
        }

        $momento = CarbonImmutable::parse($intento->momento)->setTimezone(CalendarioHabil::ZONA_HORARIA);

        $this->avisador->avisar(new AvisoParaPersonas(
            tipo: self::TIPO,
            titulo: 'Intento de entrar fuera de horario',
            cuerpo: "{$intento->nombre} intentó entrar el {$momento->format('d/m/Y')} a las {$momento->format('H:i')}, fuera de su horario de acceso.",
            userIds: $personas,
            idempotencyKey: self::TIPO.":persona:{$intento->userUuid}:{$momento->toDateString()}",
            sujeto: new SujetoDelAviso('persona', $intento->userUuid),
        ));
    }
}
