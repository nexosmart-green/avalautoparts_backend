<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

/**
 * A quién eligió el cliente que le llegue un tipo de aviso interno (avisos_suscripciones): personas, roles
 * o permisos, resueltos hoy a personas activas. Vacío si nadie lo configuró: quien avisa decide qué hacer.
 */
interface DestinatariosDeAvisos
{
    /** @return list<int> user ids, sin repetir */
    public function personasPara(string $tipoAviso): array;
}
