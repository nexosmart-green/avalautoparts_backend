<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Infrastructure;

use App\Modules\Avisos\Contracts\DestinatariosDeAvisos;
use App\Modules\Avisos\Domain\Models\SuscripcionAviso;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;

final readonly class DestinatariosPorSuscripcion implements DestinatariosDeAvisos
{
    public function __construct(private DirectorioDePersonas $directorio) {}

    public function personasPara(string $tipoAviso): array
    {
        $filas = SuscripcionAviso::query()->where('tipo_aviso', $tipoAviso)->get();

        $personas = $this->directorio->activas($this->ids($filas->pluck('user_id')->filter()->all()));
        $porRol = $this->directorio->conRoles($this->ids($filas->pluck('rol_id')->filter()->all()));
        $porPermiso = [];
        foreach ($this->directorio->permisos($this->ids($filas->pluck('permiso_id')->filter()->all())) as $permiso) {
            $porPermiso = [...$porPermiso, ...$this->directorio->conPermiso($permiso['clave'])];
        }

        $todas = array_values(array_unique([...$personas, ...$porRol, ...$porPermiso]));
        sort($todas);

        return $todas;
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
