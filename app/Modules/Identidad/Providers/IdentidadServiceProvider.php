<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Providers;

use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Modules\Identidad\Contracts\RegistradorDeActividad;
use App\Modules\Identidad\Contracts\SucursalDeSesion;
use App\Modules\Identidad\Domain\Ports\FranjasDeAcceso;
use App\Modules\Identidad\Domain\Ports\Planilla;
use App\Modules\Identidad\Events\IntentoFueraDeHorario;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Modules\Identidad\Http\Middleware\AdministraPersonas;
use App\Modules\Identidad\Http\Middleware\CerrarSesionAlTerminarElTurno;
use App\Modules\Identidad\Http\Middleware\CerrarSesionFueraDeHorario;
use App\Modules\Identidad\Http\Middleware\RegistrarActividadDeLaRuta;
use App\Modules\Identidad\Http\Middleware\RequierePermiso;
use App\Modules\Identidad\Infrastructure\DirectorioDePersonasLocal;
use App\Modules\Identidad\Infrastructure\FranjasDeAccesoCacheadas;
use App\Modules\Identidad\Infrastructure\Listeners\AvisarIntentoFueraDeHorario;
use App\Modules\Identidad\Infrastructure\Listeners\InvalidarCacheDePermisos;
use App\Modules\Identidad\Infrastructure\PermisoResolverCacheado;
use App\Modules\Identidad\Infrastructure\PlanillaXlsx;
use App\Modules\Identidad\Infrastructure\RegistradorDeActividadLocal;
use App\Modules\Identidad\Infrastructure\SucursalDeSesionHttp;
use App\Shared\Modules\ModuleServiceProvider;
use App\Shared\Permisos\CatalogoPermisos;
use App\Shared\Permisos\Permiso;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

final class IdentidadServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->scoped(PermisoResolver::class, PermisoResolverCacheado::class);
        $this->app->bind(SucursalDeSesion::class, SucursalDeSesionHttp::class);
        $this->app->scoped(RegistroDeActividad::class);
        $this->app->bind(RegistradorDeActividad::class, RegistradorDeActividadLocal::class);
        $this->app->bind(Planilla::class, PlanillaXlsx::class);
        $this->app->bind(FranjasDeAcceso::class, FranjasDeAccesoCacheadas::class);
        $this->app->bind(DirectorioDePersonas::class, DirectorioDePersonasLocal::class);
    }

    public function boot(): void
    {
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware(Permiso::MIDDLEWARE, RequierePermiso::class);
        $router->aliasMiddleware(AdministraPersonas::ALIAS, AdministraPersonas::class);
        $router->pushMiddlewareToGroup('api', CerrarSesionAlTerminarElTurno::class);
        $router->pushMiddlewareToGroup('api', CerrarSesionFueraDeHorario::class);
        $router->pushMiddlewareToGroup('api', RegistrarActividadDeLaRuta::class);
        // Tiene que correr antes de autenticar (y del throttle, que también resuelve al usuario).
        $this->antesDeAutenticar($router, CerrarSesionAlTerminarElTurno::class);
        $this->antesDeAutenticar($router, CerrarSesionFueraDeHorario::class);

        // $user->can('casos.crear') y Gate::authorize('casos.crear') leen la matriz (ADR-004 §8).
        // Las habilidades que no son un permiso del catálogo (las de las Policies: 'ver', 'mover') siguen su curso.
        Gate::before(function (Authenticatable $user, string $ability): ?bool {
            if (! $this->app->make(CatalogoPermisos::class)->existe($ability)) {
                return null;
            }

            return $this->app->make(PermisoResolver::class)->tiene((int) $user->getAuthIdentifier(), $ability) ?: null;
        });

        Event::listen(PermisosCambiados::class, InvalidarCacheDePermisos::class);
        Event::listen(IntentoFueraDeHorario::class, AvisarIntentoFueraDeHorario::class);

        parent::boot();
    }

    /** @param  class-string  $middleware */
    private function antesDeAutenticar(Router $router, string $middleware): void
    {
        $prioridad = array_values(array_diff($router->middlewarePriority, [$middleware]));
        $posicion = array_search(AuthenticatesRequests::class, $prioridad, true);
        array_splice($prioridad, $posicion === false ? 0 : $posicion, 0, [$middleware]);
        $router->middlewarePriority = $prioridad;
    }
}
