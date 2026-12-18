<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ListaAsignatura extends Model
{
    use HasFactory;

    protected $table = 'listas_asignaturas';
    protected $primaryKey = 'id_lista_asignatura';

    const CREATED_AT = 'fecha_registro';
    const UPDATED_AT = 'fecha_actualizacion';

    /** Relación muchos a muchos con estudiantes */
    public function estudiantes()
    {
        return $this->belongsToMany(
            Estudiante::class,
            'detalles_listas_asignaturas',
            'id_lista_asignatura',
            'id_estudiante'
        );
    }

    /** Relación FK con asignaturas */
    public function asignatura()
    {
        return $this->belongsTo(Asignatura::class, 'id_asignatura', 'id_asignatura');
    }

    /** Relación FK con periodos */
    public function periodo()
    {
        return $this->belongsTo(Periodo::class, 'id_periodo', 'id_periodo');
    }

    /** Relación FK con docentes */
    public function docente()
    {
        return $this->belongsTo(Docente::class, 'id_docente', 'id_docente');
    }

    /** Relación con asistencias de estudiantes */
    public function estudiantes_asistencias()
    {
        return $this->hasMany(EstudianteAsistencia::class, 'id_lista_asignatura', 'id_lista_asignatura');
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

    public function get_all_listas_asignaturas()
    {
        return $this::select('listas_asignaturas.*') // Evita la colisión de columnas con las tablas unidas
            ->join('asignaturas', 'listas_asignaturas.id_asignatura', '=', 'asignaturas.id_asignatura')
            ->join('periodos', 'listas_asignaturas.id_periodo', '=', 'periodos.id_periodo')
            ->join('gestiones', 'periodos.id_gestion', '=', 'gestiones.id_gestion')
            ->with([
                'asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',

                'periodo:id_periodo,id_gestion,periodo,posicion_ordinal,estado',
                'periodo.gestion:id_gestion,anio,estado',

                // Carga mínima esencial de docente y persona para evitar sobrecarga de datos y scraping.
                'docente:id_docente,id_persona,estado',
                'docente.persona:id_persona,apellido_paterno,apellido_materno,nombres,estado',

                'creado:id_usuario,correo',
                'modificado:id_usuario,correo',
                'eliminado:id_usuario,correo'
            ])
            ->orderBy('gestiones.anio', 'DESC')
            ->orderBy('asignaturas.asignatura', 'ASC')
            ->orderBy('periodos.posicion_ordinal', 'ASC')
            ->get();
    }

    public function get_listas_asignaturas(array $filtros = [])
    {
        return $this::select('listas_asignaturas.*')
            ->join('asignaturas', 'listas_asignaturas.id_asignatura', '=', 'asignaturas.id_asignatura')
            ->join('periodos', 'listas_asignaturas.id_periodo', '=', 'periodos.id_periodo')
            ->join('gestiones', 'periodos.id_gestion', '=', 'gestiones.id_gestion')
            ->with([
                'asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',
                'periodo:id_periodo,id_gestion,periodo,posicion_ordinal,estado',
                'periodo.gestion:id_gestion,anio,estado',
                'docente:id_docente,id_persona,estado',
                'docente.persona:id_persona,apellido_paterno,apellido_materno,nombres,estado',
                'creado:id_usuario,correo',
                'modificado:id_usuario,correo',
                'eliminado:id_usuario,correo'
            ])
            ->when(
                $filtros['nivel'] ?? null,
                fn($q, $valor) => $q->where('asignaturas.id_nivel', $valor)
            )
            ->when(
                $filtros['coordinacion'] ?? null,
                fn($q, $valor) => $q->where('asignaturas.id_coordinacion', $valor)
            )
            ->when(
                $filtros['curso'] ?? null,
                fn($q, $valor) => $q->where('asignaturas.id_curso', $valor)
            )
            ->when(
                $filtros['tipo_calificacion'] ?? null,
                fn($q, $valor) => $q->where('asignaturas.tipo_calificacion', $valor)
            )
            ->when(
                $filtros['tipo_bloque'] ?? null,
                fn($q, $valor) => $q->where('asignaturas.tipo_bloque', $valor)
            )
            ->when(
                $filtros['docente'] ?? null,
                fn($q, $valor) => $q->where('listas_asignaturas.id_docente', $valor)
            )
            ->when(
                $filtros['gestion'] ?? null,
                fn($q, $valor) => $q->where('gestiones.id_gestion', $valor)
            )
            ->when(
                $filtros['periodo'] ?? null,
                fn($q, $valor) => $q->where('periodos.id_periodo', $valor)
            )
            ->orderBy('gestiones.anio', 'DESC')
            ->orderBy('asignaturas.asignatura', 'ASC')
            ->orderBy('periodos.posicion_ordinal', 'ASC')
            ->get();
    }

    public function get_lista_asignatura(int $id_lista_asignatura)
    {
        return $this->with([
            'asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',

            'periodo:id_periodo,id_gestion,periodo,posicion_ordinal,estado',
            'periodo.gestion:id_gestion,anio,estado',

            'docente:id_docente,id_persona,estado',
            'docente.persona:id_persona,apellido_paterno,apellido_materno,nombres,estado',

            'estudiantes' => function ($query) {
                $query->select(
                    'estudiantes.id_estudiante',
                    'estudiantes.id_persona',
                    'estudiantes.id_curso',
                    'estudiantes.estado'
                )
                    ->join('personas', 'estudiantes.id_persona', '=', 'personas.id_persona')
                    ->orderBy('personas.apellido_paterno', 'ASC')
                    ->orderBy('personas.apellido_materno', 'ASC')
                    ->orderBy('personas.nombres', 'ASC');
            },
            'estudiantes.persona:id_persona,apellido_paterno,apellido_materno,nombres,estado',
            'estudiantes.persona.usuario:id_usuario,id_persona,correo,url_foto_perfil,estado',
            'estudiantes.curso:id_curso,curso,estado',

            // Carga de la relación con los conteos desglosados
            'estudiantes_asistencias' => function ($query) {
                $query->select('estudiantes_asistencias.*')
                    ->join(
                        'horarios_asignaturas',
                        'estudiantes_asistencias.id_horario_asignatura',
                        '=',
                        'horarios_asignaturas.id_horario_asignatura'
                    )
                    ->with('horario_asignatura:id_horario_asignatura,id_nivel,id_gestion,denominacion,hora_inicio,hora_fin,hora_inicio_invierno,hora_fin_invierno,estado')
                    ->withCount([
                        // 1. Total de estudiantes registrados (sin filtros)
                        'detalles_estudiantes_asistencias',

                        // 2. Conteo desglosado por tipo de asistencia
                        'detalles_estudiantes_asistencias as presentes_count' => function ($q) {
                            $q->where('tipo', 'PRESENTE');
                        },
                        'detalles_estudiantes_asistencias as atrasos_count' => function ($q) {
                            $q->where('tipo', 'ATRASO');
                        },
                        'detalles_estudiantes_asistencias as faltas_count' => function ($q) {
                            $q->where('tipo', 'FALTA');
                        },
                        'detalles_estudiantes_asistencias as licencias_count' => function ($q) {
                            $q->where('tipo', 'LICENCIA');
                        },
                        'detalles_estudiantes_asistencias as permisos_count' => function ($q) {
                            $q->where('tipo', 'PERMISO');
                        },
                        'detalles_estudiantes_asistencias as otros_count' => function ($q) {
                            $q->where('tipo', 'OTROS');
                        },
                        'detalles_estudiantes_asistencias as suspensiones_count' => function ($q) {
                            $q->where('tipo', 'SUSPENDIDO');
                        },
                    ])
                    ->orderBy('fecha', 'DESC') // Ordenar del más reciente al más antiguo
                    ->orderByRaw('CASE WHEN estudiantes_asistencias.es_horario_invierno = 1 AND horarios_asignaturas.hora_inicio_invierno IS NOT NULL THEN horarios_asignaturas.hora_inicio_invierno ELSE horarios_asignaturas.hora_inicio END DESC');
            },

            'creado:id_usuario,correo',
            'modificado:id_usuario,correo',
            'eliminado:id_usuario,correo'
        ])->findOrFail($id_lista_asignatura);
    }

    /**
     * Obtiene las clases asignadas a un docente con sus horarios 
     * y verifica si ya se tomó asistencia en la semana actual, 
     * asegurando que la fecha pertenezca al periodo en curso.
     */
    public function get_horario_semanal_docente(
        int $id_docente,
        string $fecha_hoy,
        string $inicio_semana,
        string $fin_semana,
        bool $es_horario_invierno = false
    ) {
        $ids_gestion = Periodo::where('estado', 1)
            ->whereDate('fecha_inicio', '<=', $fecha_hoy)
            ->whereDate('fecha_fin', '>=', $fecha_hoy)
            ->pluck('id_gestion')
            ->unique()
            ->values()
            ->toArray();

        if (empty($ids_gestion)) {
            return collect();
        }

        return $this::where('id_docente', $id_docente)
            ->whereHas('periodo', function ($q) use ($fecha_hoy) {
                $q->where('estado', 1)
                    ->whereDate('fecha_inicio', '<=', $fecha_hoy)
                    ->whereDate('fecha_fin', '>=', $fecha_hoy);
            })
            ->where('estado', 1)
            ->with([
                'asignatura:id_asignatura,asignatura,tipo_bloque,estado',
                'asignatura.horarios_asignaturas' => function ($q) use ($ids_gestion, $es_horario_invierno) {
                    $q->where('horarios_asignaturas.estado', 1)
                        ->whereIn('horarios_asignaturas.id_gestion', $ids_gestion)
                        ->orderByRaw($es_horario_invierno
                            ? 'COALESCE(horarios_asignaturas.hora_inicio_invierno, horarios_asignaturas.hora_inicio) ASC'
                            : 'horarios_asignaturas.hora_inicio ASC');
                },
                'estudiantes_asistencias' => function ($q) use ($inicio_semana, $fin_semana) {
                    $q->whereBetween('fecha', [$inicio_semana, $fin_semana])
                        ->select('id_estudiante_asistencia', 'id_lista_asignatura', 'id_horario_asignatura', 'fecha', 'es_horario_invierno');
                },
                'periodo:id_periodo,id_gestion,periodo,estado'
            ])
            ->get();
    }

    /**
     * Obtiene las clases asignadas a un estudiante con sus horarios, docente
     * y el estado de su asistencia personal en la semana actual,
     * asegurando que la fecha pertenezca al periodo en curso.
     */
    public function get_horario_semanal_estudiante(
        int $id_estudiante,
        string $fecha_hoy,
        string $inicio_semana,
        string $fin_semana,
        bool $es_horario_invierno = false
    ) {
        $ids_gestion = Periodo::where('estado', 1)
            ->whereDate('fecha_inicio', '<=', $fecha_hoy)
            ->whereDate('fecha_fin', '>=', $fecha_hoy)
            ->pluck('id_gestion')
            ->unique()
            ->values()
            ->toArray();

        if (empty($ids_gestion)) {
            return collect();
        }

        return $this::whereHas('estudiantes', function ($q) use ($id_estudiante) {
            $q->where('estudiantes.id_estudiante', $id_estudiante);
        })
            ->whereHas('periodo', function ($q) use ($fecha_hoy) {
                $q->where('estado', 1)
                    ->whereDate('fecha_inicio', '<=', $fecha_hoy)
                    ->whereDate('fecha_fin', '>=', $fecha_hoy);
            })
            ->where('estado', 1)
            ->with([
                'asignatura:id_asignatura,id_aula,asignatura,tipo_bloque,estado',
                'asignatura.aula:id_aula,aula',
                'asignatura.horarios_asignaturas' => function ($q) use ($ids_gestion, $es_horario_invierno) {
                    $q->where('horarios_asignaturas.estado', 1)
                        ->whereIn('horarios_asignaturas.id_gestion', $ids_gestion)
                        ->orderByRaw($es_horario_invierno
                            ? 'COALESCE(horarios_asignaturas.hora_inicio_invierno, horarios_asignaturas.hora_inicio) ASC'
                            : 'horarios_asignaturas.hora_inicio ASC');
                },
                'docente:id_docente,id_persona,estado',
                'docente.persona:id_persona,apellido_paterno,apellido_materno,nombres',
                'estudiantes_asistencias' => function ($q) use ($inicio_semana, $fin_semana, $id_estudiante) {
                    $q->whereBetween('fecha', [$inicio_semana, $fin_semana])
                        ->select('id_estudiante_asistencia', 'id_lista_asignatura', 'id_horario_asignatura', 'fecha', 'es_horario_invierno')
                        ->with([
                            'detalles_estudiantes_asistencias' => function ($qDetalle) use ($id_estudiante) {
                                $qDetalle->where('id_estudiante', $id_estudiante)
                                    ->select(
                                        'id_estudiante_asistencia',
                                        'id_estudiante',
                                        'tipo',
                                        'tiempo_atraso',
                                        'id_estudiante_licencia',
                                        'id_estudiante_suspension'
                                    );
                            }
                        ]);
                },
                'periodo:id_periodo,id_gestion,periodo,fecha_inicio,fecha_fin,estado'
            ])
            ->get();
    }

    /**
     * Obtiene la lista de asignatura con todos los metadatos institucionales
     * necesarios para renderizar una planilla individual.
     */
    public function get_datos_planilla_asistencia(int $id_lista_asignatura)
    {
        return $this->with([
            'asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',
            'asignatura.materia:id_materia,materia,abreviatura,posicion_ordinal,estado',
            'asignatura.area:id_area,id_campo,area,estado',
            'asignatura.area.campo:id_campo,campo,estado',
            'asignatura.curso:id_curso,curso,estado',
            'asignatura.nivel:id_nivel,nivel,estado',

            'periodo:id_periodo,id_gestion,periodo,fecha_inicio,fecha_fin,posicion_ordinal,estado',
            'periodo.gestion:id_gestion,anio,estado',

            'docente:id_docente,id_persona,estado',
            'docente.persona:id_persona,apellido_paterno,apellido_materno,nombres,estado',
        ])->findOrFail($id_lista_asignatura);
    }

    /**
     * Obtiene múltiples listas de asignaturas con todos sus metadatos institucionales
     * ordenadas jerárquicamente por materia y nombre de asignatura.
     */
    public function get_listas_para_planilla_combinada(array $ids_listas)
    {
        return $this::select('listas_asignaturas.*')
            ->join('asignaturas', 'listas_asignaturas.id_asignatura', '=', 'asignaturas.id_asignatura')
            ->leftJoin('materias', 'asignaturas.id_materia', '=', 'materias.id_materia')
            ->with([
                'asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',
                'asignatura.materia:id_materia,materia,abreviatura,posicion_ordinal,estado',
                'asignatura.area:id_area,id_campo,area,estado',
                'asignatura.area.campo:id_campo,campo,estado',
                'asignatura.curso:id_curso,curso,estado',
                'asignatura.nivel:id_nivel,nivel,estado',

                'periodo:id_periodo,id_gestion,periodo,fecha_inicio,fecha_fin,posicion_ordinal,estado',
                'periodo.gestion:id_gestion,anio,estado',

                'docente:id_docente,id_persona,estado',
                'docente.persona:id_persona,apellido_paterno,apellido_materno,nombres,estado',
            ])
            ->whereIn('listas_asignaturas.id_lista_asignatura', $ids_listas)
            ->orderBy('materias.posicion_ordinal', 'ASC')
            ->orderBy('asignaturas.asignatura', 'ASC')
            ->get();
    }

    /**
     * Consulta unificada de asistencias para 1 o N listas dentro del rango del periodo
     * (y opcionalmente filtradas por un mes específico), ordenadas cronológicamente
     * por fecha y hora de inicio del bloque horario.
     */
    public function get_asistencias_para_planilla(array $ids_listas, ?string $fechaInicio, ?string $fechaFin, ?int $mesFiltro = null)
    {
        return EstudianteAsistencia::select('estudiantes_asistencias.*')
            ->join(
                'horarios_asignaturas',
                'estudiantes_asistencias.id_horario_asignatura',
                '=',
                'horarios_asignaturas.id_horario_asignatura'
            )
            ->whereIn('estudiantes_asistencias.id_lista_asignatura', $ids_listas)
            ->where('estudiantes_asistencias.estado', 1)
            ->when($fechaInicio && $fechaFin, function ($q) use ($fechaInicio, $fechaFin) {
                $q->whereDate('estudiantes_asistencias.fecha', '>=', $fechaInicio)
                    ->whereDate('estudiantes_asistencias.fecha', '<=', $fechaFin);
            })
            ->when($mesFiltro, function ($q, $mes) {
                $q->whereMonth('estudiantes_asistencias.fecha', $mes);
            })
            ->with([
                'horario_asignatura:id_horario_asignatura,denominacion,hora_inicio,hora_fin,hora_inicio_invierno,hora_fin_invierno,estado',
                'detalles_estudiantes_asistencias:id_estudiante_asistencia,id_estudiante,tipo,tiempo_atraso,justificacion_permiso,id_estudiante_licencia,id_estudiante_suspension',
                'detalles_estudiantes_asistencias.estudiante_licencia:id_estudiante_licencia,id_estudiante,tipo,justificacion,fecha_inicio,fecha_fin,evidencia,estado',
                'detalles_estudiantes_asistencias.estudiante_suspension:id_estudiante_suspension,id_estudiante,motivo,fecha_inicio,fecha_fin,evidencia,estado',
            ])
            ->orderBy('estudiantes_asistencias.fecha', 'ASC')
            ->orderByRaw('CASE WHEN estudiantes_asistencias.es_horario_invierno = 1 AND horarios_asignaturas.hora_inicio_invierno IS NOT NULL THEN horarios_asignaturas.hora_inicio_invierno ELSE horarios_asignaturas.hora_inicio END ASC')
            ->orderBy('estudiantes_asistencias.id_estudiante_asistencia', 'ASC')
            ->get();
    }

    /**
     * Obtiene las listas activas de bloque 'curso' (con id_curso no nulo)
     * asignadas a un docente en un periodo específico, respetando filtros por rol.
     */
    public function get_listas_combinables(int $id_docente, int $id_periodo, array $filtros = [])
    {
        return $this::select('listas_asignaturas.*')
            ->join('asignaturas', 'listas_asignaturas.id_asignatura', '=', 'asignaturas.id_asignatura')
            ->join('cursos', 'asignaturas.id_curso', '=', 'cursos.id_curso')
            ->leftJoin('grados', 'cursos.id_grado', '=', 'grados.id_grado')
            ->leftJoin('niveles', 'asignaturas.id_nivel', '=', 'niveles.id_nivel')
            ->leftJoin('materias', 'asignaturas.id_materia', '=', 'materias.id_materia')
            ->with([
                'asignatura:id_asignatura,id_materia,id_area,id_nivel,id_coordinacion,id_curso,asignatura,tipo_bloque,estado',
                'asignatura.materia:id_materia,materia,abreviatura,posicion_ordinal',
                'asignatura.area:id_area,area,abreviatura',
                'asignatura.curso:id_curso,curso',
                'asignatura.nivel:id_nivel,nivel',
            ])
            ->withCount([
                'estudiantes_asistencias as asistencias_activas_count' => fn($q) => $q->where('estado', 1)
            ])
            ->where('listas_asignaturas.estado', 1)
            ->where('listas_asignaturas.id_docente', $id_docente)
            ->where('listas_asignaturas.id_periodo', $id_periodo)
            ->where('asignaturas.tipo_bloque', 'curso')
            ->whereNotNull('asignaturas.id_curso')
            ->when(
                $filtros['nivel'] ?? null,
                fn($q, $valor) => $q->where('asignaturas.id_nivel', $valor)
            )
            ->when(
                $filtros['coordinacion'] ?? null,
                fn($q, $valor) => $q->where('asignaturas.id_coordinacion', $valor)
            )
            ->when(
                $filtros['curso'] ?? null,
                fn($q, $valor) => $q->where('asignaturas.id_curso', $valor)
            )
            ->orderBy('niveles.posicion_ordinal', 'ASC')
            ->orderBy('grados.posicion_ordinal', 'ASC')
            ->orderBy('cursos.curso', 'ASC')
            ->orderBy('materias.posicion_ordinal', 'ASC')
            ->orderBy('asignaturas.asignatura', 'ASC')
            ->get();
    }
}
