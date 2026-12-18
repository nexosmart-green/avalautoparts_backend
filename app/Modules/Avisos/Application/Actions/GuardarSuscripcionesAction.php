<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Application\Actions;

use App\Models\User;
use App\Modules\Avisos\Contracts\Validacion;
use App\Modules\Avisos\Domain\Models\SuscripcionAviso;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** Guardar a quién le llega un tipo de aviso interno: la lista completa, como la grilla de los tramitadores. */
final readonly class GuardarSuscripcionesAction
{
    public function __construct(private DirectorioDePersonas $directorio) {}

    /**
     * @param  list<string>  $personas  uuids
     * @param  list<string>  $roles  uuids
     * @param  list<string>  $permisos  claves
     */
    public function execute(string $tipo, array $personas, array $roles, array $permisos, Actor $actor): void
    {
        Validacion::tipo($tipo);

        $userIds = User::query()->whereIn('uuid', $personas)->pluck('id')->all();
        $rolIds = $this->directorio->rolesPorUuid($roles);
        $permisoIds = $this->directorio->permisosPorClave($permisos);

        if (count($userIds) !== count(array_unique($personas)) || count($rolIds) !== count(array_unique($roles)) || count($permisoIds) !== count(array_unique($permisos))) {
            throw new ReglaDeNegocioException('destinatario_inexistente', 'Una de las personas, roles o permisos elegidos ya no existe. Recargá la pantalla.');
        }

        DB::transaction(function () use ($tipo, $userIds, $rolIds, $permisoIds, $actor): void {
            SuscripcionAviso::query()->where('tipo_aviso', $tipo)->delete();

            $filas = [
                ...array_map(fn (mixed $id): array => ['user_id' => (int) $id], $userIds),
                ...array_map(fn (int $id): array => ['rol_id' => $id], array_values($rolIds)),
                ...array_map(fn (int $id): array => ['permiso_id' => $id], array_values($permisoIds)),
            ];

            foreach ($filas as $fila) {
                SuscripcionAviso::query()->create([...$fila, 'tipo_aviso' => $tipo, 'created_by' => $actor->userId(), 'updated_by' => $actor->userId()]);
            }
        });
    }
}
