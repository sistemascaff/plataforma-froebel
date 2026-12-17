<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ColegioValidation extends FormRequest
{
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'colegio'          => 'required|string|max:150',
            'telefono'         => 'nullable|string|max:30',
            'pais'             => 'nullable|string|max:60',
            'departamento'     => 'nullable|string|max:60',
            'ciudad'           => 'nullable|string|max:60',
            'direccion'        => 'nullable|string|max:200',
            'sitio_web'        => 'nullable|url|max:150',
            'codigo_sie'       => 'nullable|string|max:30',
            'horario_invierno' => 'nullable|boolean',
        ];
    }

    /**
     * Mensajes de error personalizados.
     */
    public function messages(): array
    {
        return [
            'colegio.required'     => 'El nombre del colegio es obligatorio.',
            'colegio.string'       => 'El nombre del colegio debe ser texto válido.',
            'colegio.max'          => 'El nombre del colegio no puede superar los 150 caracteres.',

            'telefono.string'      => 'El teléfono debe ser texto válido.',
            'telefono.max'         => 'El teléfono no puede superar los 30 caracteres.',

            'pais.string'          => 'El país debe ser texto válido.',
            'pais.max'             => 'El país no puede superar los 60 caracteres.',

            'departamento.string'  => 'El departamento debe ser texto válido.',
            'departamento.max'     => 'El departamento no puede superar los 60 caracteres.',

            'ciudad.string'        => 'La ciudad debe ser texto válido.',
            'ciudad.max'           => 'La ciudad no puede superar los 60 caracteres.',

            'direccion.string'     => 'La dirección debe ser texto válido.',
            'direccion.max'        => 'La dirección no puede superar los 200 caracteres.',

            'sitio_web.url'        => 'El sitio web debe ser una URL válida (ej. https://ejemplo.edu.bo).',
            'sitio_web.max'        => 'El sitio web no puede superar los 150 caracteres.',

            'codigo_sie.string'    => 'El código SIE debe ser texto válido.',
            'codigo_sie.max'       => 'El código SIE no puede superar los 30 caracteres.',

            'horario_invierno.boolean' => 'El valor de horario de invierno no es válido.',
        ];
    }

    /**
     * Nombres amigables para los atributos.
     */
    public function attributes(): array
    {
        return [
            'colegio'          => 'nombre del colegio',
            'telefono'         => 'teléfono',
            'pais'             => 'país',
            'departamento'     => 'departamento',
            'ciudad'           => 'ciudad',
            'direccion'        => 'dirección',
            'sitio_web'        => 'sitio web',
            'codigo_sie'       => 'código SIE',
            'horario_invierno' => 'horario de invierno',
        ];
    }
}
