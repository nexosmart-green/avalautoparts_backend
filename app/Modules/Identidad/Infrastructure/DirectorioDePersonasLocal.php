<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure;

use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use Illuminate\Support\Facades\DB;

/** Con ~41 personas, recorrer las activas contra el resolver es correcto por construcción y barato. */
final readonly class DirectorioDePersonasLocal implements DirectorioDePersonas
{
    public function __construct(private PermisoResolver $resolver) {}

    public function activas(array $userIds): array
    {
        return $this->ids(DB::table('users')->whereIn('id', $userIds)->where('activo', true)->orderBy('id')->pluck('id')->all());
    }

    public function conRoles(array $rolIds): array
    {
        return $this->ids(DB::table('rol_user')
            ->join('roles', 'roles.id', '=', 'rol_user.rol_id')
            ->join('users', 'users.id', '=', 'rol_user.user_id')
            ->whereIn('rol_user.rol_id', $rolIds)->where('roles.activo', true)->where('users.activo', true)
            ->distinct()->orderBy('users.id')->pluck('users.id')->all());
    }

    public function conPermiso(string $clave): array
    {
        $activas = $this->ids(DB::table('users')->where('activo', true)->orderBy('id')->pluck('id')->all());

        return array_values(array_filter($activas, fn (int $id): bool => $this->resolver->tiene($id, $clave)));
    }

    public function rolesPorUuid(array $uuids): array
    {
        return Rol::query()->whereIn('uuid', $uuids)->pluck('id', 'uuid')->map(fn (mixed $id): int => (int) $id)->all();
    }

    public function permisosPorClave(array $claves): array
    {
        return Permiso::query()->whereIn('clave', $claves)->where('obsoleto', false)->pluck('id', 'clave')->map(fn (mixed $id): int => (int) $id)->all();
    }

    public function roles(array $ids): array
    {
        return array_values(Rol::query()->whereIn('id', $ids)->orderBy('nombre')->get()
            ->map(fn (Rol $r): array => ['id' => $r->id, 'uuid' => $r->uuid, 'nombre' => $r->nombre])->all());
    }

    public function permisos(array $ids): array
    {
        return array_values(Permiso::query()->whereIn('id', $ids)->orderBy('clave')->get()
            ->map(fn (Permiso $p): array => ['id' => $p->id, 'clave' => $p->clave, 'descripcion' => $p->descripcion])->all());
    }

    /**
     * @param  array<array-key, mixed>  $valores
     * @return list<int>
     */
    private function ids(array $valores): array
    {
        return array_values(array_map(fn (mixed $v): int => (int) $v, $valores));
    }
}
