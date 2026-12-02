<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        
        $creando = $this->route('product') === null;
        $maxImages = (int) config('aynihub.max_images', 4);

        return [
            'name'        => ['required', 'string', 'min:3', 'max:120'],
            'price'       => ['required', 'numeric', 'min:0.1', 'max:999999'],
            'unit'        => ['required', Rule::in(['kilo', 'unidad', 'arroba'])],
            'location'    => ['required', 'string', 'min:3', 'max:180'],
            'latitude'    => ['nullable', 'numeric', 'between:'.implode(',', config('aynihub.map_bounds.lat')), 'required_with:longitude'],
            'longitude'   => ['nullable', 'numeric', 'between:'.implode(',', config('aynihub.map_bounds.lng')), 'required_with:latitude'],
            'description' => ['nullable', 'string', 'max:1000'],
            'images'      => [$creando ? 'required' : 'nullable', 'array', 'min:1', 'max:'.$maxImages],
            'images.*'    => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('aynihub.max_image_kb', 2048)],
        ];
    }

    public function messages(): array
    {
        return [
            'images.required'  => __('Sube al menos una foto del producto.'),
            'images.max'       => __('Máximo :max fotos por producto.'),
            'images.*.image'   => __('El archivo debe ser una imagen.'),
            'images.*.mimes'   => __('Solo se permiten fotos JPG, PNG o WEBP.'),
            'images.*.max'     => __('Cada foto debe pesar máximo 2 MB.'),
            'latitude.between'  => __('La ubicación debe estar dentro de Chinchero, Cusco.'),
            'longitude.between' => __('La ubicación debe estar dentro de Chinchero, Cusco.'),
        ];
    }
}
