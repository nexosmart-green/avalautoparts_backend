<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Un destinatario de un tipo de aviso interno: una persona, un rol o un permiso (uno solo por fila).
 *
 * @property int $id
 * @property string $uuid
 * @property string $tipo_aviso
 * @property int|null $user_id
 * @property int|null $rol_id
 * @property int|null $permiso_id
 */
final class SuscripcionAviso extends Model
{
    use HasUuids;

    protected $table = 'avisos_suscripciones';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }
}
