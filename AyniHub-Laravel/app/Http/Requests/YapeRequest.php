<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** El productor sube su QR de Yape (imagen) y, opcionalmente, su número de celular. */
class YapeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el rol lo controla el middleware role:productor
    }

    protected function prepareForValidation(): void
    {
        if (! is_string($this->phone)) {
            return;
        }

        // Acepta "987 654 321", "987-654-321" o "+51 987654321"
        $digits = preg_replace('/\D+/', '', $this->phone);
        if (strlen($digits) === 11 && str_starts_with($digits, '51')) {
            $digits = substr($digits, 2);
        }

        $this->merge(['phone' => $digits === '' ? null : $digits]);
    }

    public function rules(): array
    {
        return [
            // Obligatorio solo si aún no tiene QR y tampoco envía número
            'qr'    => [
                Rule::requiredIf(fn () => $this->user()->yape_qr === null && ! $this->filled('phone')),
                'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048',
            ],
            'phone' => ['nullable', 'string', 'regex:/^9\d{8}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'qr.required' => __('Sube la imagen de tu QR de Yape.'),
            'qr.image'    => __('El archivo debe ser una imagen.'),
            'qr.mimes'    => __('Solo se permiten imágenes JPG, PNG o WEBP.'),
            'qr.max'      => __('El QR debe pesar máximo 2 MB.'),
            'phone.regex' => __('Escribe un celular válido de 9 dígitos (empieza con 9).'),
        ];
    }
}
