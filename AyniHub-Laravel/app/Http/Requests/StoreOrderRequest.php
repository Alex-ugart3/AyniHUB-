<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        return [
            'product_id'       => ['required', 'integer', 'exists:products,id'],
            'quantity'         => ['required', 'integer', 'min:1', 'max:1000'],
            'delivery_method'  => ['required', Rule::in(['recojo', 'envio'])],
            'delivery_address' => ['nullable', 'string', 'min:5', 'max:160', 'required_if:delivery_method,envio'],
            'delivery_date'    => ['nullable', 'date', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(60)->toDateString()],
            'payment_method'   => ['required', Rule::in(['yape', 'plin', 'efectivo'])],
            'note'             => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.exists'              => __('Ese producto ya no existe.'),
            'quantity.min'                   => __('La cantidad mínima es 1.'),
            'quantity.max'                   => __('La cantidad máxima por pedido es 1000.'),
            'quantity.integer'               => __('La cantidad debe ser un número entero.'),
            'delivery_address.required_if'   => __('Indica la dirección para el envío.'),
            'delivery_date.after_or_equal'   => __('La fecha de entrega no puede ser anterior a hoy.'),
            'delivery_date.before_or_equal'  => __('La fecha de entrega debe ser dentro de los próximos 60 días.'),
        ];
    }
}
