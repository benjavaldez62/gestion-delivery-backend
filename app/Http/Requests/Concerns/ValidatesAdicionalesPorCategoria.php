<?php

namespace App\Http\Requests\Concerns;

use App\Models\Adicional;
use Illuminate\Validation\Validator;

trait ValidatesAdicionalesPorCategoria
{
    protected function validarAdicionalesPorCategoria(
        Validator $validator,
        array $adicionalIds,
        ?int $categoriaId,
        string $attribute
    ): void {
        $validAdicionalIds = array_filter(
            $adicionalIds,
            static fn ($adicionalId): bool => is_int($adicionalId) ||
                (is_string($adicionalId) && ctype_digit($adicionalId))
        );

        if ($validAdicionalIds === []) {
            return;
        }

        $adicionales = Adicional::query()
            ->whereIn('id', $validAdicionalIds)
            ->get(['id', 'categoria_id'])
            ->keyBy('id');

        foreach ($adicionalIds as $index => $adicionalId) {
            if (! is_int($adicionalId) && (! is_string($adicionalId) || ! ctype_digit($adicionalId))) {
                continue;
            }

            $adicional = $adicionales->get((int) $adicionalId);
            if ($adicional && $adicional->categoria_id !== null && (int) $adicional->categoria_id !== $categoriaId) {
                $validator->errors()->add(
                    "{$attribute}.{$index}",
                    'El adicional seleccionado no pertenece a la categoría del producto ni es global.'
                );
            }
        }
    }
}
