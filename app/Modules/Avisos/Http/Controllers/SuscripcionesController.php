<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Controllers;

use App\Models\User;
use App\Modules\Avisos\Application\Actions\GuardarSuscripcionesAction;
use App\Modules\Avisos\Domain\Models\SuscripcionAviso;
use App\Modules\Avisos\Http\Requests\SuscripcionesRequest;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * A quién le llega cada tipo de aviso interno (§5.2 "a quienes ustedes elijan"): personas, roles o permisos.
 * Hoy lo usa el intento de entrar fuera de horario (`fuera_de_horario`).
 */
final readonly class SuscripcionesController
{
    public function __construct(private DirectorioDePersonas $directorio) {}

    public function show(string $tipo): JsonResponse
    {
        return ApiResponse::success($this->configuracion($tipo));
    }

    public function update(SuscripcionesRequest $request, string $tipo, GuardarSuscripcionesAction $guardar): JsonResponse
    {
        $guardar->execute($tipo, $request->lista('personas'), $request->lista('roles'), $request->lista('permisos'), Actor::desde($request));

        return ApiResponse::success($this->configuracion($tipo), 'Se guardó a quién le llega el aviso.');
    }

    /** @return array<string, mixed> */
    private function configuracion(string $tipo): array
    {
        $filas = SuscripcionAviso::query()->where('tipo_aviso', $tipo)->get();
        $ids = fn (string $columna): array => array_values(array_map(fn (mixed $v): int => (int) $v, $filas->pluck($columna)->filter()->all()));

        return [
            'tipo' => $tipo,
            'personas' => array_values(User::query()->whereIn('id', $ids('user_id'))->orderBy('name')->get()
                ->map(fn (User $u): array => ['uuid' => $u->uuid, 'nombre' => $u->name, 'activo' => $u->activo])->all()),
            'roles' => array_map(fn (array $r): array => ['uuid' => $r['uuid'], 'nombre' => $r['nombre']], $this->directorio->roles($ids('rol_id'))),
            'permisos' => array_map(fn (array $p): array => ['clave' => $p['clave'], 'descripcion' => $p['descripcion']], $this->directorio->permisos($ids('permiso_id'))),
        ];
    }
}
