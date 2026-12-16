<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAdicionalesPorCategoria;
use App\Models\PedidoItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePedidoItemRequest extends FormRequest
{
    use ValidatesAdicionalesPorCategoria;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cantidad' => [
                'required',
                'integer',
                'min:1',
            ],
            'producto_id' => [
                'sometimes',
                'integer',
                Rule::exists('productos', 'id')->where(function ($query) {
                    $query->where('activo', true)
                        ->whereNull('deleted_at');
                }),
            ],
            'adicionales' => [
                'nullable',
                'array',
            ],
            'adicionales.*' => [
                'integer',
                'distinct',
                Rule::exists('adicionals', 'id')->where(function ($query) {
                    $query->where('activo', true)
                        ->whereNull('deleted_at');
                }),
            ],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad debe ser mayor a 0.',
            'producto_id.integer' => 'El ID del producto debe ser un número entero.',
            'producto_id.exists' => 'El producto seleccionado no existe o no se encuentra activo.',
            'adicionales.array' => 'Los adicionales deben ser proporcionados en una lista.',
            'adicionales.*.integer' => 'Cada adicional debe ser un identificador numérico.',
            'adicionales.*.distinct' => 'No se pueden repetir adicionales en el mismo ítem.',
            'adicionales.*.exists' => 'Uno o más adicionales seleccionados no existen o se encuentran inactivos.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $pedidoItemParam = $this->route('pedidoItem');
            $item = $pedidoItemParam instanceof PedidoItem
                ? $pedidoItemParam
                : PedidoItem::with('producto')->find($pedidoItemParam);

            if ($item && $item->producto && (! $item->producto->activo || $item->producto->trashed())) {
                $validator->errors()->add(
                    'producto_id',
                    'No se puede modificar un ítem cuyo producto se encuentra inactivo.'
                );
            }

            $adicionalIds = $this->input('adicionales');
            if ($item && $item->producto && is_array($adicionalIds)) {
                $this->validarAdicionalesPorCategoria(
                    $validator,
                    $adicionalIds,
                    $item->producto->categoria_id === null ? null : (int) $item->producto->categoria_id,
                    'adicionales'
                );
            }
        });
    }
}
