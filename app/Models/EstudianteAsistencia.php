<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EstudianteAsistencia extends Model
{
    use HasFactory;

    protected $table = 'estudiantes_asistencias';
    protected $primaryKey = 'id_estudiante_asistencia';

    const CREATED_AT = 'fecha_registro';
    const UPDATED_AT = 'fecha_actualizacion';

    /** Relación muchos a muchos con estudiantes */
    public function estudiantes()
    {
        return $this->belongsToMany(
            Estudiante::class,
            'detalles_estudiantes_asistencias',
            'id_estudiante_asistencia',
            'id_estudiante'
        )->withPivot(['tipo', 'tiempo_atraso', 'justificacion_permiso', 'id_estudiante_licencia', 'id_estudiante_suspension']);
    }

    /** Relación FK con listas_asignaturas */
    public function lista_asignatura()
    {
        return $this->belongsTo(ListaAsignatura::class, 'id_lista_asignatura', 'id_lista_asignatura');
    }

    /** Relación FK con horarios */
    public function horario_asignatura()
    {
        return $this->belongsTo(HorarioAsignatura::class, 'id_horario_asignatura', 'id_horario_asignatura');
    }

    /** Relación uno a muchos con los detalles de asistencia */
    public function detalles_estudiantes_asistencias()
    {
        return $this->hasMany(DetalleEstudianteAsistencia::class, 'id_estudiante_asistencia', 'id_estudiante_asistencia');
    }

    /** Relación con atributo de auditoría */
    public function creado()
    {
        return $this->belongsTo(Usuario::class, 'creado_por', 'id_usuario');
    }

    /** Relación con atributo de auditoría */
    public function modificado()
    {
        return $this->belongsTo(Usuario::class, 'modificado_por', 'id_usuario');
    }

    /** Relación con atributo de auditoría */
    public function eliminado()
    {
        return $this->belongsTo(Usuario::class, 'eliminado_por', 'id_usuario');
    }

    public function get_all_estudiantes_asistencias()
    {
        return $this::select('estudiantes_asistencias.*')
            ->join('horarios_asignaturas', 'estudiantes_asistencias.id_horario_asignatura', '=', 'horarios_asignaturas.id_horario_asignatura')
            ->with([
                'lista_asignatura:id_lista_asignatura,id_asignatura,id_periodo,id_docente,estado',
                'lista_asignatura.asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',
                'lista_asignatura.docente:id_docente,id_persona,estado',
                'lista_asignatura.docente.persona:id_persona,id_colegio,apellido_paterno,apellido_materno,nombres,tipo_perfil',
                'lista_asignatura.periodo:id_periodo,id_gestion,periodo,posicion_ordinal,estado',
                'lista_asignatura.periodo.gestion:id_gestion,anio,estado',
                'horario_asignatura:id_horario_asignatura,denominacion,hora_inicio,hora_fin,hora_inicio_invierno,hora_fin_invierno,estado',

                'creado:id_usuario,correo',
                'modificado:id_usuario,correo',
                'eliminado:id_usuario,correo'
            ])
            ->withCount([
                // 1. Conteo total
                'detalles_estudiantes_asistencias',

                // 2. Detalle de conteo por tipo de asistencia
                'detalles_estudiantes_asistencias as presentes_count' => function ($query) {
                    $query->where('tipo', 'PRESENTE');
                },
                'detalles_estudiantes_asistencias as atrasos_count' => function ($query) {
                    $query->where('tipo', 'ATRASO');
                },
                'detalles_estudiantes_asistencias as faltas_count' => function ($query) {
                    $query->where('tipo', 'FALTA');
                },
                'detalles_estudiantes_asistencias as licencias_count' => function ($query) {
                    $query->where('tipo', 'LICENCIA');
                },
                'detalles_estudiantes_asistencias as permisos_count' => function ($query) {
                    $query->where('tipo', 'PERMISO');
                },
                'detalles_estudiantes_asistencias as suspendidos_count' => function ($query) {
                    $query->where('tipo', 'SUSPENDIDO');
                },
                'detalles_estudiantes_asistencias as otros_count' => function ($query) {
                    $query->where('tipo', 'OTROS');
                }
            ])
            ->orderBy('estudiantes_asistencias.fecha', 'DESC')
            ->orderByRaw('CASE WHEN estudiantes_asistencias.es_horario_invierno = 1 AND horarios_asignaturas.hora_inicio_invierno IS NOT NULL THEN horarios_asignaturas.hora_inicio_invierno ELSE horarios_asignaturas.hora_inicio END DESC')
            ->get();
    }

    public function get_estudiantes_asistencias(array $filtros = [])
    {
        return $this::select('estudiantes_asistencias.*')
            ->join('horarios_asignaturas', 'estudiantes_asistencias.id_horario_asignatura', '=', 'horarios_asignaturas.id_horario_asignatura')
            ->join('listas_asignaturas', 'estudiantes_asistencias.id_lista_asignatura', '=', 'listas_asignaturas.id_lista_asignatura')
            ->join('asignaturas', 'listas_asignaturas.id_asignatura', '=', 'asignaturas.id_asignatura')
            ->with([
                'lista_asignatura:id_lista_asignatura,id_asignatura,id_periodo,id_docente,estado',
                'lista_asignatura.asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',
                'lista_asignatura.docente:id_docente,id_persona,estado',
                'lista_asignatura.docente.persona:id_persona,id_colegio,apellido_paterno,apellido_materno,nombres,tipo_perfil',
                'lista_asignatura.periodo:id_periodo,id_gestion,periodo,posicion_ordinal,estado',
                'lista_asignatura.periodo.gestion:id_gestion,anio,estado',
                'horario_asignatura:id_horario_asignatura,denominacion,hora_inicio,hora_fin,hora_inicio_invierno,hora_fin_invierno,estado',

                'creado:id_usuario,correo',
                'modificado:id_usuario,correo',
                'eliminado:id_usuario,correo'
            ])
            ->withCount([
                // 1. Conteo total
                'detalles_estudiantes_asistencias',

                // 2. Detalle de conteo por tipo de asistencia
                'detalles_estudiantes_asistencias as presentes_count' => function ($query) {
                    $query->where('tipo', 'PRESENTE');
                },
                'detalles_estudiantes_asistencias as atrasos_count' => function ($query) {
                    $query->where('tipo', 'ATRASO');
                },
                'detalles_estudiantes_asistencias as faltas_count' => function ($query) {
                    $query->where('tipo', 'FALTA');
                },
                'detalles_estudiantes_asistencias as licencias_count' => function ($query) {
                    $query->where('tipo', 'LICENCIA');
                },
                'detalles_estudiantes_asistencias as permisos_count' => function ($query) {
                    $query->where('tipo', 'PERMISO');
                },
                'detalles_estudiantes_asistencias as suspendidos_count' => function ($query) {
                    $query->where('tipo', 'SUSPENDIDO');
                },
                'detalles_estudiantes_asistencias as otros_count' => function ($query) {
                    $query->where('tipo', 'OTROS');
                }
            ])
            // ==========================================
            // FILTROS DE RANGO DE FECHAS (ASISTENCIA)
            // ==========================================
            ->when(
                $filtros['fecha_exacta'] ?? null,
                fn($q, $fecha) => $q->whereDate('estudiantes_asistencias.fecha', $fecha)
            )
            ->when(
                isset($filtros['fecha_inicio']) && isset($filtros['fecha_fin']),
                fn($q) => $q->whereBetween('estudiantes_asistencias.fecha', [
                    $filtros['fecha_inicio'],
                    $filtros['fecha_fin']
                ])
            )

            // ==========================================
            // FILTROS ACADÉMICOS Y JERÁRQUICOS
            // ==========================================
            ->when(
                $filtros['nivel'] ?? null,
                fn($q, $valor) => $q->where('asignaturas.id_nivel', $valor)
            )
            ->when(
                $filtros['coordinacion'] ?? null,
                fn($q, $valor) => $q->where('asignaturas.id_coordinacion', $valor)
            )
            ->when(
                $filtros['docente'] ?? null,
                fn($q, $valor) => $q->where('listas_asignaturas.id_docente', $valor)
            )
            ->when(
                $filtros['periodo'] ?? null,
                fn($q, $valor) => $q->where('listas_asignaturas.id_periodo', $valor)
            )
            ->when(
                isset($filtros['es_horario_no_regular']),
                function ($q) use ($filtros) {
                    if ($filtros['es_horario_no_regular'] === 1) {
                        $q->where('estudiantes_asistencias.es_horario_no_regular', 1);
                    } else {
                        $q->where(function ($sub) {
                            $sub->whereNull('estudiantes_asistencias.es_horario_no_regular')
                                ->orWhere('estudiantes_asistencias.es_horario_no_regular', 0);
                        });
                    }
                }
            )
            ->when(
                isset($filtros['es_horario_invierno']),
                fn($q) => $q->where('estudiantes_asistencias.es_horario_invierno', $filtros['es_horario_invierno'])
            )
            ->orderBy('estudiantes_asistencias.fecha', 'DESC')
            ->orderByRaw('CASE WHEN estudiantes_asistencias.es_horario_invierno = 1 AND horarios_asignaturas.hora_inicio_invierno IS NOT NULL THEN horarios_asignaturas.hora_inicio_invierno ELSE horarios_asignaturas.hora_inicio END DESC')
            ->get();
    }

    public function get_estudiante_asistencia($id_estudiante_asistencia)
    {
        return $this->with([
            'detalles_estudiantes_asistencias' => function ($query) {
                $query->select('detalles_estudiantes_asistencias.*')
                    ->join('estudiantes', 'detalles_estudiantes_asistencias.id_estudiante', '=', 'estudiantes.id_estudiante')
                    ->join('personas', 'estudiantes.id_persona', '=', 'personas.id_persona')
                    ->orderBy('personas.apellido_paterno', 'ASC')
                    ->orderBy('personas.apellido_materno', 'ASC')
                    ->orderBy('personas.nombres', 'ASC');
            },

            // Las sub-relaciones se cargan normalmente
            'detalles_estudiantes_asistencias.estudiante:id_estudiante,id_persona,id_curso,estado',
            'detalles_estudiantes_asistencias.estudiante.persona:id_persona,id_colegio,apellido_paterno,apellido_materno,nombres,tipo_perfil,estado',
            'detalles_estudiantes_asistencias.estudiante.persona.usuario:id_usuario,id_persona,url_foto_perfil,estado',
            'detalles_estudiantes_asistencias.estudiante.curso:id_curso,id_grado,id_paralelo,curso,estado',
            'detalles_estudiantes_asistencias.estudiante_licencia:id_estudiante_licencia,id_estudiante,tipo,justificacion,fecha_inicio,fecha_fin,evidencia,estado',
            'detalles_estudiantes_asistencias.estudiante_suspension:id_estudiante_suspension,id_estudiante,motivo,fecha_inicio,fecha_fin,evidencia,estado',

            'lista_asignatura:id_lista_asignatura,id_asignatura,id_periodo,id_docente,estado',
            'lista_asignatura.asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',
            'lista_asignatura.docente:id_docente,id_persona,estado',
            'lista_asignatura.docente.persona:id_persona,id_colegio,apellido_paterno,apellido_materno,nombres,tipo_perfil',
            'lista_asignatura.periodo:id_periodo,id_gestion,periodo,posicion_ordinal,estado',
            'lista_asignatura.periodo.gestion:id_gestion,anio,estado',

            'horario_asignatura:id_horario_asignatura,denominacion,hora_inicio,hora_fin,hora_inicio_invierno,hora_fin_invierno,estado',
            
            'creado:id_usuario,correo',
            'modificado:id_usuario,correo',
            'eliminado:id_usuario,correo'
        ])->findOrFail($id_estudiante_asistencia);
    }
}
