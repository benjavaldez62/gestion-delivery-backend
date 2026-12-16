<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAdicionalesPorCategoria;
use App\Models\Producto;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePedidoItemRequest extends FormRequest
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
            'producto_id' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')->where(function ($query) {
                    $query->where('activo', true)
                        ->whereNull('deleted_at');
                }),
            ],
            'cantidad' => [
                'required',
                'integer',
                'min:1',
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $adicionalIds = $this->input('adicionales', []);
            if (! is_array($adicionalIds) || $adicionalIds === []) {
                return;
            }

            $productoId = $this->input('producto_id');
            if (! is_int($productoId) && (! is_string($productoId) || ! ctype_digit($productoId))) {
                return;
            }

            $producto = Producto::find($productoId);
            if ($producto) {
                $this->validarAdicionalesPorCategoria(
                    $validator,
                    $adicionalIds,
                    $producto->categoria_id === null ? null : (int) $producto->categoria_id,
                    'adicionales'
                );
            }
        });
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'producto_id.required' => 'El producto es obligatorio.',
            'producto_id.integer' => 'El ID del producto debe ser un número entero.',
            'producto_id.exists' => 'El producto seleccionado no existe o no se encuentra activo.',
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad debe ser mayor a 0.',
            'adicionales.array' => 'Los adicionales deben ser proporcionados en una lista.',
            'adicionales.*.integer' => 'Cada adicional debe ser un identificador numérico.',
            'adicionales.*.distinct' => 'No se pueden repetir adicionales en el mismo ítem.',
            'adicionales.*.exists' => 'Uno o más adicionales seleccionados no existen o se encuentran inactivos.',
        ];
    }
}
