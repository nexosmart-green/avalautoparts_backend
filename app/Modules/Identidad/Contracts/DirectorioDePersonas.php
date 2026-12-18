<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

/**
 * A quién mandarle algo según la matriz, sin leer las tablas de Identidad: personas activas por rol o
 * por permiso efectivo, y la traducción de los identificadores públicos de roles y permisos.
 * Lo usa Avisos para "a quién le llega cada tipo de aviso" (avisos_suscripciones).
 */
interface DirectorioDePersonas
{
    /**
     * @param  list<int>  $userIds
     * @return list<int> las que siguen activas
     */
    public function activas(array $userIds): array;

    /**
     * @param  list<int>  $rolIds
     * @return list<int> personas activas con alguno de esos roles (activos)
     */
    public function conRoles(array $rolIds): array;

    /** @return list<int> personas activas que hoy tienen ese permiso efectivo (roles, ajustes, externo) */
    public function conPermiso(string $clave): array;

    /**
     * @param  list<string>  $uuids
     * @return array<string, int> uuid → id de los roles que existen
     */
    public function rolesPorUuid(array $uuids): array;

    /**
     * @param  list<string>  $claves
     * @return array<string, int> clave → id de los permisos vigentes
     */
    public function permisosPorClave(array $claves): array;

    /**
     * @param  list<int>  $ids
     * @return list<array{id: int, uuid: string, nombre: string}>
     */
    public function roles(array $ids): array;

    /**
     * @param  list<int>  $ids
     * @return list<array{id: int, clave: string, descripcion: string}>
     */
    public function permisos(array $ids): array;
}
