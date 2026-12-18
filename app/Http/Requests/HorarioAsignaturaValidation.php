<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HorarioAsignaturaValidation extends FormRequest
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
        $reglas_hora_inicio = [
            'required',
            'date_format:H:i',
            Rule::unique('horarios_asignaturas')
                ->where('id_gestion', $this->id_gestion)
                ->where('id_nivel', $this->id_nivel)
                ->ignore($this->route('horario_asignatura'), 'id_horario_asignatura'),
        ];

        $reglas_hora_fin = [
            'required',
            'date_format:H:i',
        ];

        return [
            'denominacion' => 'required|string|max:45',

            'hora_inicio' => $reglas_hora_inicio,
            'hora_fin' => [...$reglas_hora_fin, 'after:hora_inicio'],

            'hora_inicio_invierno' => $reglas_hora_inicio,
            'hora_fin_invierno' => [...$reglas_hora_fin, 'after:hora_inicio_invierno'],

            'id_gestion' => 'required|exists:gestiones,id_gestion',
            'id_nivel' => 'required|exists:niveles,id_nivel',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hora_inicio.required' => 'La hora de inicio es obligatoria.',
            'hora_inicio.date_format' => 'La hora de inicio debe tener el formato HH:mm.',
            'hora_inicio.unique' => 'Ya existe un horario con la misma hora de inicio para la gestión y nivel seleccionados.',

            'hora_fin.required' => 'La hora de fin es obligatoria.',
            'hora_fin.date_format' => 'La hora de fin debe tener el formato HH:mm.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',

            'hora_inicio_invierno.required' => 'La hora de inicio de invierno es obligatoria.',
            'hora_inicio_invierno.date_format' => 'La hora de inicio de invierno debe tener el formato HH:mm.',
            'hora_inicio_invierno.unique' => 'Ya existe un horario de invierno con la misma hora de inicio para la gestión y nivel seleccionados.',

            'hora_fin_invierno.required' => 'La hora de fin de invierno es obligatoria.',
            'hora_fin_invierno.date_format' => 'La hora de fin de invierno debe tener el formato HH:mm.',
            'hora_fin_invierno.after' => 'La hora de fin de invierno debe ser posterior a la hora de inicio de invierno.',

            'id_gestion.required' => 'La gestión es obligatoria.',
            'id_gestion.exists' => 'La gestión seleccionada no existe.',

            'id_nivel.required' => 'El nivel es obligatorio.',
            'id_nivel.exists' => 'El nivel seleccionado no existe.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'denominacion' => 'denominación',
            'hora_inicio' => 'hora de inicio',
            'hora_fin' => 'hora de fin',
            'hora_inicio_invierno' => 'hora de inicio de invierno',
            'hora_fin_invierno' => 'hora de fin de invierno',
            'id_gestion' => 'gestión',
            'id_nivel' => 'nivel',
        ];
    }
}
