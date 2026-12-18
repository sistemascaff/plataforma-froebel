<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleEstudianteAsistencia extends Model
{
    protected $table = 'detalles_estudiantes_asistencias';

    // No tiene primary key autoincremental
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false; // No tiene created_at / updated_at

    protected $fillable = [
        'id_estudiante_asistencia',
        'id_estudiante',
        'tipo',
        'tiempo_atraso',
        'justificacion_permiso',
        'id_estudiante_licencia',
        'id_estudiante_suspension'
    ];

    // Relación hacia el estudiante
    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class, 'id_estudiante');
    }

    // Relación hacia la licencia
    public function estudiante_licencia()
    {
        return $this->belongsTo(EstudianteLicencia::class, 'id_estudiante_licencia');
    }

    // Relación hacia la suspensión
    public function estudiante_suspension()
    {
        return $this->belongsTo(EstudianteSuspension::class, 'id_estudiante_suspension');
    }

    // Relación hacia la asistencia
    public function estudiante_asistencia()
    {
        return $this->belongsTo(EstudianteAsistencia::class, 'id_estudiante_asistencia');
    }

    /**
     * Obtiene el reporte plano de atrasos, faltas, licencias, permisos y otros
     * Soporta filtrado por nivel (Subdirector) y coordinación (Coordinador)
     */
    public function get_reporte_incidencias(array $filtros = [])
    {
        return $this::select('detalles_estudiantes_asistencias.*') // Previene colisión de columnas
            // Joins estratégicos
            ->join('estudiantes_asistencias', 'detalles_estudiantes_asistencias.id_estudiante_asistencia', '=', 'estudiantes_asistencias.id_estudiante_asistencia')
            ->leftJoin('horarios_asignaturas', 'estudiantes_asistencias.id_horario_asignatura', '=', 'horarios_asignaturas.id_horario_asignatura')
            ->join('estudiantes', 'detalles_estudiantes_asistencias.id_estudiante', '=', 'estudiantes.id_estudiante')
            ->join('cursos', 'estudiantes.id_curso', '=', 'cursos.id_curso')
            ->join('personas as persona_estudiante', 'estudiantes.id_persona', '=', 'persona_estudiante.id_persona')
            ->join('listas_asignaturas', 'estudiantes_asistencias.id_lista_asignatura', '=', 'listas_asignaturas.id_lista_asignatura')
            ->join('asignaturas', 'listas_asignaturas.id_asignatura', '=', 'asignaturas.id_asignatura')
            ->leftJoin('docentes', 'listas_asignaturas.id_docente', '=', 'docentes.id_docente')
            ->leftJoin('personas as persona_docente', 'docentes.id_persona', '=', 'persona_docente.id_persona')

            // Eager Loading para la vista/Excel
            ->with([
                'estudiante_asistencia:id_estudiante_asistencia,id_lista_asignatura,id_horario_asignatura,fecha,justificacion_otros,es_horario_no_regular,es_horario_invierno,estado',
                'estudiante_asistencia.horario_asignatura:id_horario_asignatura,id_nivel,id_gestion,denominacion,hora_inicio,hora_fin,hora_inicio_invierno,hora_fin_invierno,estado',
                'estudiante.curso:id_curso,id_grado,id_paralelo,curso,estado',
                'estudiante:id_estudiante,id_persona,id_curso,estado',
                'estudiante.persona:id_persona,id_colegio,apellido_paterno,apellido_materno,nombres',
                'estudiante_asistencia.lista_asignatura:id_lista_asignatura,id_asignatura,id_periodo,id_docente,estado',
                'estudiante_asistencia.lista_asignatura.asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',
                'estudiante_asistencia.lista_asignatura.docente:id_docente,id_persona,id_nivel,id_coordinacion,estado',
                'estudiante_asistencia.lista_asignatura.docente.persona:id_persona,id_colegio,apellido_paterno,apellido_materno,nombres',
                'estudiante_licencia:id_estudiante_licencia,id_estudiante,tipo,justificacion,fecha_inicio,fecha_fin,evidencia,solicitado_por,estado',
                'estudiante_suspension:id_estudiante_suspension,id_estudiante,motivo,fecha_inicio,fecha_fin,evidencia,estado'
            ])
            // Solo incidencias
            ->whereIn('detalles_estudiantes_asistencias.tipo', ['ATRASO', 'FALTA', 'LICENCIA', 'PERMISO', 'SUSPENDIDO'])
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
            // FILTROS DINÁMICOS POR ROL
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
                $filtros['id_curso'] ?? null,
                fn($q, $valor) => $q->where('cursos.id_curso', $valor)
            )
            // ==========================================
            // FILTROS DE HORARIOS
            // ==========================================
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

            // ORDENAMIENTO (Fecha -> Horario -> Curso -> Estudiante)
            ->orderBy('estudiantes_asistencias.fecha', 'DESC')
            ->orderByRaw('CASE WHEN estudiantes_asistencias.es_horario_invierno = 1 AND horarios_asignaturas.hora_inicio_invierno IS NOT NULL THEN horarios_asignaturas.hora_inicio_invierno ELSE horarios_asignaturas.hora_inicio END ASC')
            ->orderBy('cursos.curso', 'ASC')
            ->orderBy('persona_estudiante.apellido_paterno', 'ASC')
            ->orderBy('persona_estudiante.apellido_materno', 'ASC')
            ->orderBy('persona_estudiante.nombres', 'ASC')
            ->get();
    }
}
