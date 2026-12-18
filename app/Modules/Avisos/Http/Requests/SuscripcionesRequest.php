<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SuscripcionesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'personas' => ['present', 'array', 'max:100'],
            'personas.*' => ['uuid', 'distinct'],
            'roles' => ['present', 'array', 'max:50'],
            'roles.*' => ['uuid', 'distinct'],
            'permisos' => ['present', 'array', 'max:50'],
            'permisos.*' => ['string', 'max:80', 'distinct'],
        ];
    }

    /** @return list<string> */
    public function lista(string $campo): array
    {
        return array_values(array_map('strval', (array) $this->validated($campo, [])));
    }
}
