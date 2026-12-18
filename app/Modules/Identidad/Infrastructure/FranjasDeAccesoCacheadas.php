<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure;

use App\Modules\Identidad\Domain\Ports\FranjasDeAcceso;
use App\Shared\Calendario\Feriado;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\DB;

/**
 * Se consulta en cada request (la sesión abierta se cierra al terminar la franja): cache por persona con la
 * misma versión global que los permisos, que sube con cualquier cambio de roles (PermisosCambiados).
 */
final readonly class FranjasDeAccesoCacheadas implements FranjasDeAcceso
{
    private const int TTL_SECONDS = 600;

    public function __construct(
        private Cache $cache,
        private VersionPermisos $version,
    ) {}

    public function deLaPersona(int $userId): array
    {
        /** @var list<list<array{dias: list<int>, desde: string, hasta: string}>|null> */
        return $this->cache->remember(
            "franjas:{$this->version->actual()}:user:{$userId}",
            self::TTL_SECONDS,
            fn (): array => DB::table('rol_user')
                ->join('roles', 'roles.id', '=', 'rol_user.rol_id')
                ->where('rol_user.user_id', $userId)
                ->where('roles.activo', true)
                ->orderBy('roles.id')
                ->pluck('roles.franja_acceso')
                ->map(fn (mixed $json): ?array => $json === null ? null : (array) json_decode((string) $json, true))
                ->values()->all(),
        );
    }

    public function esFeriado(string $fecha): bool
    {
        return (bool) $this->cache->remember("feriado:{$fecha}", self::TTL_SECONDS, fn (): bool => Feriado::query()->whereDate('fecha', $fecha)->exists());
    }
}
