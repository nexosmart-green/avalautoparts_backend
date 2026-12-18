<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Providers;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisadorDeTramitadores;
use App\Modules\Avisos\Contracts\DestinatariosDeAvisos;
use App\Modules\Avisos\Contracts\RegistroMensajesPreseteados;
use App\Modules\Avisos\Domain\Ports\CorreoDeAvisos;
use App\Modules\Avisos\Infrastructure\AvisadorDeTramitadoresPorCorreo;
use App\Modules\Avisos\Infrastructure\AvisadorPorBandeja;
use App\Modules\Avisos\Infrastructure\DestinatariosPorSuscripcion;
use App\Modules\Avisos\Infrastructure\Mail\CorreoDeAvisosPorCola;
use App\Modules\Avisos\Infrastructure\RegistroMensajesPreseteadosEnPlantillas;
use App\Shared\Modules\ModuleServiceProvider;

final class AvisosServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->bind(Avisador::class, AvisadorPorBandeja::class);
        $this->app->bind(DestinatariosDeAvisos::class, DestinatariosPorSuscripcion::class);
        $this->app->bind(AvisadorDeTramitadores::class, AvisadorDeTramitadoresPorCorreo::class);
        $this->app->bind(CorreoDeAvisos::class, CorreoDeAvisosPorCola::class);
        $this->app->bind(RegistroMensajesPreseteados::class, RegistroMensajesPreseteadosEnPlantillas::class);
    }
}
