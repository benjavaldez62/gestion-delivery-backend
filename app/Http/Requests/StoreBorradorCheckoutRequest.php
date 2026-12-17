<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAdicionalesPorCategoria;
use App\Models\Producto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBorradorCheckoutRequest extends FormRequest
{
    use ValidatesAdicionalesPorCategoria;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre_cliente' => ['required', 'string', 'max:25', 'regex:/\S/'],
            'direccion' => ['required', 'string', 'max:25', 'regex:/\S/'],
            'telefono' => ['required', 'string', 'regex:/^\+?[0-9]{1,25}$/'],
            'notas' => ['nullable', 'string', 'max:255'],
            'metodo_pago' => ['required', Rule::in(['efectivo'])],
            'monto_recibido' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'prohibited_unless:metodo_pago,efectivo'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->where('activo', true)->whereNull('deleted_at')],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.adicionales' => ['present', 'array', 'max:30'],
            'items.*.adicionales.*' => ['integer', Rule::exists('adicionals', 'id')->where('activo', true)->whereNull('deleted_at')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $items = $this->input('items', []);
            if (! is_array($items)) {
                return;
            }

            foreach ($items as $index => $item) {
                if (! is_array($item) || ! is_array($item['adicionales'] ?? null)) {
                    continue;
                }

                $productoId = $item['producto_id'] ?? null;
                if (! is_int($productoId) && (! is_string($productoId) || ! ctype_digit($productoId))) {
                    continue;
                }

                $producto = Producto::find($productoId);
                if ($producto) {
                    $this->validarAdicionalesPorCategoria(
                        $validator,
                        $item['adicionales'],
                        $producto->categoria_id === null ? null : (int) $producto->categoria_id,
                        "items.{$index}.adicionales"
                    );
                }
            }
        });
    }
}
