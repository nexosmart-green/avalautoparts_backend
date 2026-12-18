<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Controllers;

use App\Modules\Identidad\Application\Actions\AuthenticateUserAction;
use App\Modules\Identidad\Application\Actions\ChangeSucursalAction;
use App\Modules\Identidad\Application\Queries\PerfilQuery;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Contracts\IdentidadParametro;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Exceptions\CredencialesInvalidas;
use App\Modules\Identidad\Domain\Exceptions\FueraDeHorario;
use App\Modules\Identidad\Http\Middleware\CerrarSesionAlTerminarElTurno;
use App\Modules\Identidad\Http\Requests\CambiarSucursalRequest;
use App\Modules\Identidad\Http\Requests\LoginRequest;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Shared\Auth\Actor;
use App\Shared\Auth\Origen;
use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Parametros\Parametros;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/** Entrar, salir, quién soy y cambiar de sucursal sin volver a entrar (C.0). */
final readonly class SesionController
{
    public function __construct(private PerfilQuery $perfil) {}

    /** Lista pública: la pantalla de entrar la necesita antes de saber quién es la persona. */
    public function sucursales(Ubicaciones $ubicaciones): JsonResponse
    {
        return ApiResponse::success(array_map(
            static fn (UbicacionResumen $u): array => ['uuid' => $u->uuid, 'nombre' => $u->nombre],
            $ubicaciones->propiasActivas(),
        ));
    }

    public function login(LoginRequest $request, AuthenticateUserAction $authenticate, Parametros $parametros): JsonResponse
    {
        $claveUsuario = 'login:'.mb_strtolower(trim($request->string('usuario')->toString())).'|'.$request->ip();
        $claveIp = 'login-ip:'.$request->ip();
        $ventana = (int) config('security.login.ventana_segundos');

        if (RateLimiter::tooManyAttempts($claveUsuario, (int) config('security.login.max_por_usuario'))
            || RateLimiter::tooManyAttempts($claveIp, (int) config('security.login.max_por_ip'))) {
            $segundos = max(RateLimiter::availableIn($claveUsuario), RateLimiter::availableIn($claveIp));

            return ApiResponse::error(
                "Demasiados intentos. Probá de nuevo en {$segundos} segundos.",
                Response::HTTP_TOO_MANY_REQUESTS,
                ['usuario' => ["Demasiados intentos. Probá de nuevo en {$segundos} segundos."]],
                headers: ['Retry-After' => (string) $segundos],
            );
        }

        try {
            [$user, $sucursal] = $authenticate->execute($request->toData(), Origen::desde($request));
        } catch (CredencialesInvalidas $e) {
            RateLimiter::hit($claveUsuario, $ventana);
            RateLimiter::hit($claveIp, $ventana);

            return ApiResponse::error($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, ['usuario' => [$e->getMessage()]]);
        } catch (FueraDeHorario $e) {
            RateLimiter::clear($claveUsuario);

            return ApiResponse::error($e->getMessage(), Response::HTTP_FORBIDDEN, ['acceso' => FueraDeHorario::CODIGO]);
        }

        RateLimiter::clear($claveUsuario);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $turnoVenceAt = now()->addHours($parametros->entero(IdentidadParametro::SesionHorasTurno))->getTimestamp();
        $request->session()->put(Actor::SESION_SUCURSAL, $sucursal->id);
        $request->session()->put(CerrarSesionAlTerminarElTurno::SESION_TURNO_VENCE, $turnoVenceAt);

        return ApiResponse::success($this->perfil->de($user, $sucursal->id, $turnoVenceAt), 'Bienvenido.');
    }

    public function me(Request $request): JsonResponse
    {
        $actor = Actor::desde($request);
        $turno = $request->session()->get(CerrarSesionAlTerminarElTurno::SESION_TURNO_VENCE);

        return ApiResponse::success($this->perfil->de($actor->user, $actor->sucursalId, is_int($turno) ? $turno : null));
    }

    public function cambiarSucursal(CambiarSucursalRequest $request, ChangeSucursalAction $change): JsonResponse
    {
        $actor = Actor::desde($request);
        $sucursal = $change->execute($request->string('sucursal')->toString(), $actor);
        $request->session()->put(Actor::SESION_SUCURSAL, $sucursal->id);
        $turno = $request->session()->get(CerrarSesionAlTerminarElTurno::SESION_TURNO_VENCE);

        return ApiResponse::success(
            $this->perfil->de($actor->user, $sucursal->id, is_int($turno) ? $turno : null),
            "Ahora estás trabajando en {$sucursal->nombre}.",
        );
    }

    public function logout(Request $request, RegistroDeActividad $actividad): JsonResponse
    {
        $actor = Actor::desde($request);
        $actividad->registrar('auth.logout', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ApiResponse::success(null, 'Sesión cerrada.');
    }
}
