<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Middleware;

use App\Modules\Identidad\Application\Services\ControlDeHorario;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Exceptions\FueraDeHorario;
use App\Shared\Auth\Origen;
use App\Shared\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Auth\AuthManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si la sesión ya estaba abierta y terminó la franja de la persona, se cierra en la próxima request
 * (ADR-004 §7). Queda en el registro de actividad; no es un intento de entrar, así que no se avisa a nadie.
 */
final readonly class CerrarSesionFueraDeHorario
{
    public function __construct(
        private AuthManager $auth,
        private ControlDeHorario $horario,
        private RegistroDeActividad $actividad,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = $this->auth->guard('web');
        $userId = $guard->id();

        if ($userId === null || $this->horario->dentroDeHorario((int) $userId)) {
            return $next($request);
        }

        $this->actividad->registrar('auth.sesion_fuera_de_horario', ResultadoActividad::Denegado, (int) $userId, Origen::desde($request));

        $guard->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        $this->auth->forgetGuards();

        return ApiResponse::error(
            'Terminó tu horario de acceso: se cerró la sesión.',
            Response::HTTP_UNAUTHORIZED,
            ['acceso' => FueraDeHorario::CODIGO],
        );
    }
}
