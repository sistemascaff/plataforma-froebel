<?php

namespace App\Http\Controllers;

use App\Models\Asignatura;
use App\Models\Colegio;
use App\Models\Coordinacion;
use App\Models\Curso;
use App\Models\DetalleEstudianteAsistencia;
use App\Models\DetalleListaAsignatura;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\EstudianteAsistencia;
use App\Models\EstudianteLicencia;
use App\Models\EstudianteSuspension;
use App\Models\ListaAsignatura;
use App\Models\HorarioAsignatura;
use App\Models\Nivel;
use App\Models\Periodo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class EstudianteAsistenciaController extends Controller
{
    public function view_index()
    {
        $this->authorize('viewAny', EstudianteAsistencia::class);

        $tipo_perfil = Auth::user()->persona?->tipo_perfil;

        $niveles = (new Nivel())->get_all_niveles();
        $coordinaciones = (new Coordinacion())->get_all_coordinaciones();
        $docentes = (new Docente())->get_all_docentes();
        $periodos = (new Periodo())->get_all_periodos();

        return view('estudiantes_asistencias.index', [
            'head_title' => 'GESTIÓN DE ASISTENCIAS',
            'tipo_perfil' => $tipo_perfil,
            'niveles' => $niveles,
            'coordinaciones' => $coordinaciones,
            'docentes' => $docentes,
            'periodos' => $periodos,
        ]);
    }

    public function view_create($lista_asignatura)
    {
        $id_lista_asignatura = $lista_asignatura;
        $lista_asignatura = (new ListaAsignatura())->get_lista_asignatura($id_lista_asignatura);

        $this->authorize('create', [EstudianteAsistencia::class, $lista_asignatura]);

        $asignatura = $lista_asignatura->asignatura;
        $anio_gestion = $lista_asignatura->periodo->gestion->anio;
        $anio_actual = date('Y');

        $cambios = []; // Array para registrar los mensajes de cambios para el docente

        // 1. Validar que la lista sea de la gestión actual y el periodo esté activo
        if ($anio_gestion == $anio_actual && $lista_asignatura->periodo->estado == 1) {

            // ====================================================================
            // LÓGICA PARA BLOQUE: CURSO
            // ====================================================================
            if ($asignatura->tipo_bloque === 'curso' && !is_null($asignatura->id_curso)) {
                // A.1 LIMPIEZA INACTIVOS
                $inactivosAEliminar = DetalleListaAsignatura::with('estudiante.persona')
                    ->where('id_lista_asignatura', $id_lista_asignatura)
                    ->whereHas('estudiante', fn($q) => $q->where('estado', 0))
                    ->get();

                if ($inactivosAEliminar->isNotEmpty()) {
                    foreach ($inactivosAEliminar as $detalle) {
                        $persona = $detalle->estudiante->persona;
                        $cambios[] = "<p class='text-danger mb-2'><i class='fa-solid fa-user-minus me-2'></i> Se ha retirado de la lista al estudiante <b>{$persona->apellidos_nombres}</b> (Retirado/Inactivo).</p>";
                    }
                    DetalleListaAsignatura::whereIn('id_estudiante', $inactivosAEliminar->pluck('id_estudiante'))
                        ->where('id_lista_asignatura', $id_lista_asignatura)
                        ->delete();
                }

                // A.2 LIMPIEZA AJENOS (Cambios de paralelo/curso)
                $ajenosAEliminar = DetalleListaAsignatura::with('estudiante.persona', 'estudiante.curso')
                    ->where('id_lista_asignatura', $id_lista_asignatura)
                    ->whereHas('estudiante', fn($q) => $q->where('id_curso', '!=', $asignatura->id_curso))
                    ->get();

                if ($ajenosAEliminar->isNotEmpty()) {
                    foreach ($ajenosAEliminar as $detalle) {
                        $persona = $detalle->estudiante->persona;
                        $cursoErroneo = $detalle->estudiante->curso->curso ?? 'Otro curso';
                        $cambios[] = "<p class='text-danger mb-2'><i class='fa-solid fa-user-slash me-2'></i> Se ha retirado a <b>{$persona->apellidos_nombres}</b> porque ahora pertenece a <b>{$cursoErroneo}</b>.</p>";
                    }
                    DetalleListaAsignatura::whereIn('id_estudiante', $ajenosAEliminar->pluck('id_estudiante'))
                        ->where('id_lista_asignatura', $id_lista_asignatura)
                        ->delete();
                }

                // B. INSERCIÓN: IDs actuales en lista (limpios de inactivos y ajenos)
                $estudiantesEnLista = DetalleListaAsignatura::where('id_lista_asignatura', $id_lista_asignatura)
                    ->pluck('id_estudiante')
                    ->toArray();

                // C. FALTANTES: Agregar los que no estén y sigan activos en el curso actual
                $estudiantesFaltantes = Estudiante::with('persona')
                    ->where('id_curso', $asignatura->id_curso)
                    ->where('estado', 1)
                    ->whereNotIn('id_estudiante', $estudiantesEnLista)
                    ->get();

                if ($estudiantesFaltantes->isNotEmpty()) {
                    $nuevosDetalles = [];
                    foreach ($estudiantesFaltantes as $estudiante) {
                        $persona = $estudiante->persona;
                        $cambios[] = "<p class='text-success mb-2'><i class='fa-solid fa-user-plus me-2'></i> Se ha incorporado a la lista al estudiante <b>{$persona->apellidos_nombres}</b>.</p>";
                        $nuevosDetalles[] = [
                            'id_lista_asignatura' => $id_lista_asignatura,
                            'id_estudiante'       => $estudiante->id_estudiante,
                        ];
                    }
                    DetalleListaAsignatura::insert($nuevosDetalles);
                }

                // ====================================================================
                // LÓGICA PARA BLOQUE: MIXTO
                // ====================================================================
            } elseif ($asignatura->tipo_bloque === 'mixto' && is_null($asignatura->id_curso)) {
                // A. LIMPIEZA ÚNICAMENTE: Retirar estudiantes inactivos
                $detallesAEliminar = DetalleListaAsignatura::with('estudiante.persona')
                    ->where('id_lista_asignatura', $id_lista_asignatura)
                    ->whereHas('estudiante', fn($q) => $q->where('estado', 0))
                    ->get();

                if ($detallesAEliminar->isNotEmpty()) {
                    foreach ($detallesAEliminar as $detalle) {
                        $persona = $detalle->estudiante->persona;
                        $cambios[] = "<p class='text-danger mb-2'><i class='fa-solid fa-user-minus me-2'></i> Se ha retirado automáticamente de la lista mixta al estudiante <b>{$persona->apellidos_nombres}</b> (Retirado/Inactivo).</p>";
                    }
                    DetalleListaAsignatura::whereIn('id_estudiante', $detallesAEliminar->pluck('id_estudiante'))
                        ->where('id_lista_asignatura', $id_lista_asignatura)
                        ->delete();
                }
            }
        }

        // 2. Recargar siempre la relación de estudiantes con ordenamiento alfabético estricto
        $lista_asignatura->load([
            'estudiantes' => function ($query) {
                $query->join('personas', 'estudiantes.id_persona', '=', 'personas.id_persona')
                    ->orderBy('personas.apellido_paterno', 'asc')
                    ->orderBy('personas.apellido_materno', 'asc')
                    ->orderBy('personas.nombres', 'asc')
                    ->select('estudiantes.*');
            },
            'estudiantes.persona.usuario',
            'estudiantes.curso'
        ]);

        // 3. Obtener horarios activos de la asignatura correspondientes a la gestión del periodo
        $id_gestion = $lista_asignatura->periodo->id_gestion;

        $a = Asignatura::with([
            'horarios_asignaturas' => function ($q) use ($id_gestion) {
                $q->select(
                    'horarios_asignaturas.id_horario_asignatura',
                    'horarios_asignaturas.id_nivel',
                    'horarios_asignaturas.id_gestion',
                    'horarios_asignaturas.denominacion',
                    'horarios_asignaturas.hora_inicio',
                    'horarios_asignaturas.hora_fin',
                    'horarios_asignaturas.hora_inicio_invierno',
                    'horarios_asignaturas.hora_fin_invierno',
                    'horarios_asignaturas.estado'
                )
                    ->where('horarios_asignaturas.id_gestion', $id_gestion)
                    ->where('horarios_asignaturas.estado', 1);
            },
            'horarios_asignaturas.gestion:id_gestion,anio,estado'
        ])->findOrFail($lista_asignatura->id_asignatura);

        $horarios = $a->horarios_asignaturas;
        $es_horario_invierno = (bool) Colegio::where('id_colegio', 1)->value('horario_invierno');

        // 4. Obtener licencias y suspensiones vigentes (ya con la nómina sincronizada)
        $estudiantes_licencias = [];
        $estudiantes_suspensiones = [];

        if ($lista_asignatura->estudiantes->isNotEmpty()) {
            $estudiantesIds = $lista_asignatura->estudiantes->pluck('id_estudiante')->toArray();

            $licenciasActivas = EstudianteLicencia::whereIn('id_estudiante', $estudiantesIds)
                ->where('fecha_inicio', '<=', now())
                ->where('fecha_fin', '>=', now())
                ->where('estado', 1)
                ->get()
                ->groupBy('id_estudiante');

            $suspensionesActivas = EstudianteSuspension::whereIn('id_estudiante', $estudiantesIds)
                ->where('fecha_inicio', '<=', now())
                ->where('fecha_fin', '>=', now())
                ->where('estado', 1)
                ->get()
                ->groupBy('id_estudiante');

            foreach ($estudiantesIds as $id) {
                if ($licenciasActivas->has($id)) {
                    $estudiantes_licencias[$id] = $licenciasActivas[$id];
                }
                if ($suspensionesActivas->has($id)) {
                    $estudiantes_suspensiones[$id] = $suspensionesActivas[$id];
                }
            }
        }

        return view('estudiantes_asistencias.create', [
            'head_title' => 'CREAR ASISTENCIA',
            'lista_asignatura' => $lista_asignatura,
            'estudiantes_licencias' => $estudiantes_licencias,
            'estudiantes_suspensiones' => $estudiantes_suspensiones,
            'horarios' => $horarios,
            'es_horario_invierno' => $es_horario_invierno,
            'cambios' => $cambios,
        ]);
    }

    public function view_update($estudiante_asistencia)
    {
        // 1. Obtener el registro principal con todas sus relaciones cargadas
        $asistencia = (new EstudianteAsistencia())->get_estudiante_asistencia($estudiante_asistencia);

        $this->authorize('update', $asistencia);

        $estudiantes_licencias = [];
        $estudiantes_suspensiones = [];

        // 2. Obtener horarios de la asignatura correspondientes a la gestión del periodo
        $id_gestion = $asistencia->lista_asignatura->periodo->id_gestion;
        $id_horario_actual = $asistencia->id_horario_asignatura;

        $asignatura = Asignatura::with([
            'horarios_asignaturas' => function ($q) use ($id_gestion, $id_horario_actual) {
                $q->select(
                    'horarios_asignaturas.id_horario_asignatura',
                    'horarios_asignaturas.id_nivel',
                    'horarios_asignaturas.id_gestion',
                    'horarios_asignaturas.denominacion',
                    'horarios_asignaturas.hora_inicio',
                    'horarios_asignaturas.hora_fin',
                    'horarios_asignaturas.hora_inicio_invierno',
                    'horarios_asignaturas.hora_fin_invierno',
                    'horarios_asignaturas.estado'
                )
                    ->where('horarios_asignaturas.id_gestion', $id_gestion)
                    ->where(function ($sub) use ($id_horario_actual) {
                        $sub->where('horarios_asignaturas.estado', 1)
                            ->orWhere('horarios_asignaturas.id_horario_asignatura', $id_horario_actual);
                    });
            },
            'horarios_asignaturas.gestion:id_gestion,anio,estado'
        ])->findOrFail($asistencia->lista_asignatura->id_asignatura);

        $horarios = $asignatura->horarios_asignaturas;

        // 3. Obtener licencias y suspensiones vigentes para la fecha de la asistencia
        if ($asistencia->detalles_estudiantes_asistencias->isNotEmpty()) {
            $estudiantesIds = $asistencia->detalles_estudiantes_asistencias->pluck('id_estudiante')->toArray();

            // Usamos la fecha de la asistencia para el cruce
            $fechaAsistencia = $asistencia->fecha;

            $licenciasActivas = EstudianteLicencia::whereIn('id_estudiante', $estudiantesIds)
                ->where('fecha_inicio', '<=', $fechaAsistencia . ' 23:59:59')
                ->where('fecha_fin', '>=', $fechaAsistencia . ' 00:00:00')
                ->where('estado', 1)
                ->get()
                ->groupBy('id_estudiante');

            $suspensionesActivas = EstudianteSuspension::whereIn('id_estudiante', $estudiantesIds)
                ->where('fecha_inicio', '<=', $fechaAsistencia . ' 23:59:59')
                ->where('fecha_fin', '>=', $fechaAsistencia . ' 00:00:00')
                ->where('estado', 1)
                ->get()
                ->groupBy('id_estudiante');

            foreach ($estudiantesIds as $id) {
                if ($licenciasActivas->has($id)) {
                    $estudiantes_licencias[$id] = $licenciasActivas[$id];
                }
                if ($suspensionesActivas->has($id)) {
                    $estudiantes_suspensiones[$id] = $suspensionesActivas[$id];
                }
            }
        }

        return view('estudiantes_asistencias.update', [
            'head_title' => 'ACTUALIZAR ASISTENCIA',
            'estudiante_asistencia' => $asistencia,
            'estudiantes_licencias' => $estudiantes_licencias,
            'estudiantes_suspensiones' => $estudiantes_suspensiones,
            'horarios' => $horarios,
            'es_horario_invierno' => (bool) $asistencia->es_horario_invierno,
        ]);
    }

    public function view_reportes()
    {
        $this->authorize('viewAny', EstudianteAsistencia::class);

        $niveles = (new Nivel())->get_all_niveles();
        $cursos = (new Curso())->get_all_cursos();
        $coordinaciones = (new Coordinacion())->get_all_coordinaciones();
        $docentes = (new Docente())->get_all_docentes();

        return view('estudiantes_asistencias.reportes', [
            'head_title' => 'REPORTES DE ASISTENCIAS',
            'niveles' => $niveles,
            'coordinaciones' => $coordinaciones,
            'cursos' => $cursos,
            'docentes' => $docentes,
        ]);
    }

    public function view_details($estudiante_asistencia)
    {
        $estudiante_asistencia = (new EstudianteAsistencia())->get_estudiante_asistencia($estudiante_asistencia);

        $this->authorize('view', $estudiante_asistencia);

        return view('estudiantes_asistencias.details', [
            'head_title' => 'DETALLES DE ASISTENCIA',
            'estudiante_asistencia' => $estudiante_asistencia,
        ]);
    }

    public function listar(Request $request)
    {
        $this->authorize('viewAny', EstudianteAsistencia::class);

        $tipo_perfil = Auth::user()->persona?->tipo_perfil;
        $filtros = [];
        $estudiantes_asistencias = null;
        $now = now();

        // Filtros dinámicos (Desde la vista)
        if ($request->filled('rango_fechas')) {
            switch ($request->rango_fechas) {
                case 'hoy':
                    $filtros['fecha_exacta'] = $now->format('Y-m-d');
                    break;

                case 'esta_semana':
                    // Rango de lunes a domingo de la semana en curso
                    $filtros['fecha_inicio'] = $now->copy()->startOfWeek()->format('Y-m-d');
                    $filtros['fecha_fin']    = $now->copy()->endOfWeek()->format('Y-m-d');
                    break;

                case 'este_mes':
                    // Rango del primer al último día del mes en curso
                    $filtros['fecha_inicio'] = $now->copy()->startOfMonth()->format('Y-m-d');
                    $filtros['fecha_fin']    = $now->copy()->endOfMonth()->format('Y-m-d');
                    break;

                case 'personalizado':
                    if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
                        $filtros['fecha_inicio'] = $request->fecha_inicio;
                        $filtros['fecha_fin']    = $request->fecha_fin;
                    }
                    break;
            }
        }

        if ($request->filled('id_nivel')) {
            $filtros['nivel'] = $request->id_nivel;
        }
        if ($request->filled('id_coordinacion')) {
            $filtros['coordinacion'] = $request->id_coordinacion;
        }
        if ($request->filled('id_docente')) {
            $filtros['docente'] = $request->id_docente;
        }
        if ($request->filled('id_periodo')) {
            $filtros['periodo'] = $request->id_periodo;
        }
        if ($request->filled('es_horario_no_regular')) {
            $filtros['es_horario_no_regular'] = (int) $request->es_horario_no_regular;
        }
        if ($request->filled('es_horario_invierno')) {
            $filtros['es_horario_invierno'] = (int) $request->es_horario_invierno;
        }

        // Si el usuario tiene un perfil que requiere filtrado automático, aplicamos esos filtros
        if ($tipo_perfil === 'DIRECTOR DE NIVEL') {
            $filtros['nivel'] = Auth::user()->persona?->docente?->id_nivel;
            $estudiantes_asistencias = (new EstudianteAsistencia())->get_estudiantes_asistencias($filtros);
        } else if ($tipo_perfil === 'COORDINADOR') {
            $filtros['coordinacion'] = Auth::user()->persona?->docente?->id_coordinacion;
            $estudiantes_asistencias = (new EstudianteAsistencia())->get_estudiantes_asistencias($filtros);
        } else if ($tipo_perfil === 'DOCENTE') {
            $filtros['docente'] = Auth::user()->persona?->docente?->id_docente;
            $estudiantes_asistencias = (new EstudianteAsistencia())->get_estudiantes_asistencias($filtros);
        } elseif ($filtros && count($filtros) > 0) {
            $estudiantes_asistencias = (new EstudianteAsistencia())->get_estudiantes_asistencias($filtros);
        } else {
            $estudiantes_asistencias = (new EstudianteAsistencia())->get_all_estudiantes_asistencias();
        }

        return response()->json([
            'data' => $estudiantes_asistencias
        ]);
    }

    public function listar_reporte_incidencias(Request $request)
    {
        $this->authorize('viewAny', EstudianteAsistencia::class);

        $tipo_perfil = Auth::user()->persona?->tipo_perfil;
        $filtros = [];
        $now = now();

        // Filtros dinámicos (Desde la vista)
        if ($request->filled('rango_fechas')) {
            switch ($request->rango_fechas) {
                case 'hoy':
                    $filtros['fecha_exacta'] = $now->format('Y-m-d');
                    break;

                case 'esta_semana':
                    // Rango de lunes a domingo de la semana en curso
                    $filtros['fecha_inicio'] = $now->copy()->startOfWeek()->format('Y-m-d');
                    $filtros['fecha_fin']    = $now->copy()->endOfWeek()->format('Y-m-d');
                    break;

                case 'este_mes':
                    // Rango del primer al último día del mes en curso
                    $filtros['fecha_inicio'] = $now->copy()->startOfMonth()->format('Y-m-d');
                    $filtros['fecha_fin']    = $now->copy()->endOfMonth()->format('Y-m-d');
                    break;

                case 'este_anio':
                    // Rango del primer al último día del año en curso
                    $filtros['fecha_inicio'] = $now->copy()->startOfYear()->format('Y-m-d');
                    $filtros['fecha_fin']    = $now->copy()->endOfYear()->format('Y-m-d');
                    break;

                case 'personalizado':
                    if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
                        $filtros['fecha_inicio'] = $request->fecha_inicio;
                        $filtros['fecha_fin']    = $request->fecha_fin;
                    }
                    break;
            }
        }
        if ($request->filled('id_nivel')) {
            $filtros['nivel'] = $request->id_nivel;
        }
        if ($request->filled('id_coordinacion')) {
            $filtros['coordinacion'] = $request->id_coordinacion;
        }
        if ($request->filled('id_docente')) {
            $filtros['docente'] = $request->id_docente;
        }
        if ($request->filled('id_curso')) {
            $filtros['id_curso'] = $request->id_curso;
        }
        if ($request->filled('es_horario_no_regular')) {
            $filtros['es_horario_no_regular'] = (int) $request->es_horario_no_regular;
        }
        if ($request->filled('es_horario_invierno')) {
            $filtros['es_horario_invierno'] = (int) $request->es_horario_invierno;
        }

        // Filtros inmutables (Según el perfil del usuario)
        if ($tipo_perfil === 'DIRECTOR DE NIVEL') {
            $filtros['nivel'] = Auth::user()->persona?->docente?->id_nivel;
        } else if ($tipo_perfil === 'COORDINADOR') {
            $filtros['coordinacion'] = Auth::user()->persona?->docente?->id_coordinacion;
        } else if ($tipo_perfil === 'DOCENTE') {
            $filtros['docente'] = Auth::user()->persona?->docente?->id_docente;
        }

        $reporte_incidencias = (new DetalleEstudianteAsistencia())->get_reporte_incidencias($filtros);

        return response()->json([
            'data' => $reporte_incidencias
        ]);
    }

    public function mostrar(Request $request)
    {
        $estudiante_asistencia = (new EstudianteAsistencia())->get_estudiante_asistencia($request->estudiante_asistencia);

        $this->authorize('view', $estudiante_asistencia);

        return response()->json([
            'data' => $estudiante_asistencia
        ]);
    }

    public function create(Request $request)
    {
        // Precargamos la relación 'periodo' y 'asignatura' para validaciones de integridad
        $lista = ListaAsignatura::with(['periodo', 'asignatura'])->findOrFail($request->id_lista_asignatura);

        $this->authorize('create', [EstudianteAsistencia::class, $lista]);

        $periodo = $lista->periodo;

        if ($periodo->estado !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede crear asistencias cuyo periodo no está activo.'
            ], 422);
        }

        // Validación de integridad: el periodo debe contar con fechas configuradas
        if (!$periodo || !$periodo->fecha_inicio || !$periodo->fecha_fin) {
            return response()->json([
                'success' => false,
                'message' => 'El periodo académico asociado a esta lista no tiene configuradas sus fechas de inicio y fin.'
            ], 422);
        }

        $request->validate([
            'id_lista_asignatura' => 'required|integer|exists:listas_asignaturas,id_lista_asignatura',
            'id_horario' => 'required|integer|exists:horarios_asignaturas,id_horario_asignatura',
            'es_horario_no_regular' => 'nullable|boolean',
            'fecha' => [
                'required',
                'date',
                'before_or_equal:today',
                'after_or_equal:' . $periodo->fecha_inicio,
                'before_or_equal:' . $periodo->fecha_fin,
            ],
            'justificacion_otros' => 'nullable|string|in:ACTIVIDAD CURRICULAR,ACTIVIDAD EXTRACURRICULAR',
            'estudiantes' => 'required|array|min:1',
            'estudiantes.*.id_estudiante' => 'required|integer|exists:estudiantes,id_estudiante',
            'estudiantes.*.tipo' => 'required|string|in:PRESENTE,FALTA,ATRASO,LICENCIA,PERMISO,OTROS,SUSPENDIDO',
            'estudiantes.*.tiempo_atraso' => 'nullable|integer|min:0|max:60',
            'estudiantes.*.justificacion_permiso' => 'required_if:estudiantes.*.tipo,PERMISO|nullable|string|max:100',
            'estudiantes.*.id_estudiante_licencia' => 'nullable|integer|exists:estudiantes_licencias,id_estudiante_licencia',
            'estudiantes.*.id_estudiante_suspension' => 'nullable|integer|exists:estudiantes_suspensiones,id_estudiante_suspension',
        ], [
            'fecha.after_or_equal' => "La fecha seleccionada no puede ser anterior al inicio del periodo ({$periodo->periodo}: {$periodo->fecha_inicio}).",
            'fecha.before_or_equal' => "La fecha seleccionada debe estar dentro del periodo ({$periodo->periodo}: hasta {$periodo->fecha_fin}) y no superar la fecha actual.",
            'estudiantes.*.justificacion_permiso.required_if' => 'Debe ingresar una justificación para cada estudiante marcado con PERMISO.',
            'estudiantes.*.justificacion_permiso.max' => 'La justificación del permiso no puede exceder los 100 caracteres.',
        ]);

        $esHorarioNoRegular = $request->boolean('es_horario_no_regular');
        $horario = HorarioAsignatura::findOrFail($request->id_horario);

        // Validar que el horario pertenezca a la misma gestión del periodo de la lista
        if ((int) $horario->id_gestion !== (int) $periodo->id_gestion) {
            return response()->json([
                'success' => false,
                'message' => 'El horario seleccionado no corresponde a la gestión del periodo académico de esta lista.'
            ], 422);
        }

        // Validación de integridad del horario seleccionado (Regular vs No Regular)
        if ($esHorarioNoRegular) {
            if ((int) $horario->id_nivel !== (int) $lista->asignatura->id_nivel || (int) $horario->estado !== 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'El horario no regular seleccionado no está activo o no pertenece al nivel académico de la asignatura.'
                ], 422);
            }
        } else {
            $diaSemanaFecha = Carbon::parse($request->fecha)->dayOfWeekIso; // 1 = Lunes, 7 = Domingo
            $perteneceHorarioRegular = DB::table('detalles_horarios_asignaturas')
                ->where('id_asignatura', $lista->id_asignatura)
                ->where('id_horario_asignatura', $request->id_horario)
                ->where('dia_semana', $diaSemanaFecha)
                ->exists();

            if (!$perteneceHorarioRegular) {
                return response()->json([
                    'success' => false,
                    'message' => 'El horario seleccionado no corresponde al horario regular de la asignatura para el día de la fecha indicada.'
                ], 422);
            }
        }

        // Validación de Regla de Negocio para "OTROS"
        $tiposEnviados = collect($request->estudiantes)->pluck('tipo');
        $esModoOtros = $tiposEnviados->contains('OTROS') || $request->filled('justificacion_otros');

        if ($esModoOtros) {
            if (!$request->filled('justificacion_otros')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Debe seleccionar una justificación obligatoria (ACTIVIDAD CURRICULAR o ACTIVIDAD EXTRACURRICULAR) cuando el tipo de asistencia es OTROS.'
                ], 422);
            }

            // En modo OTROS solo pueden coexistir OTROS, LICENCIA y SUSPENDIDO (por prioridad)
            $tiposInvalidosEnOtros = $tiposEnviados->diff(['OTROS', 'LICENCIA', 'SUSPENDIDO']);
            if ($tiposInvalidosEnOtros->isNotEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cuando la asistencia es de tipo OTROS, engloba a toda la clase y no puede combinarse con Presentes, Faltas, Atrasos o Permisos.'
                ], 422);
            }
        }

        // 1. Validación de Duplicidad (uk_asistencia)
        $existeAsistencia = EstudianteAsistencia::where('id_lista_asignatura', $request->id_lista_asignatura)
            ->where('id_horario_asignatura', $request->id_horario)
            ->where('fecha', $request->fecha)
            ->exists();

        if ($existeAsistencia) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un registro de asistencia para esta materia, horario y fecha seleccionada.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // 2. Seguridad: Validar que los estudiantes pertenecen realmente a la lista
            $lista->loadMissing('estudiantes');
            $estudiantesValidos = $lista->estudiantes->pluck('id_estudiante')->toArray();

            // 3. Preparar cruce exacto de fechas con suspensiones y licencias (2 consultas en lote)
            $esHorarioInvierno = (bool) Colegio::where('id_colegio', 1)->value('horario_invierno');

            $horaInicio = ($esHorarioInvierno && !empty($horario->hora_inicio_invierno))
                ? $horario->hora_inicio_invierno
                : $horario->hora_inicio;

            $horaFin = ($esHorarioInvierno && !empty($horario->hora_fin_invierno))
                ? $horario->hora_fin_invierno
                : $horario->hora_fin;

            $inicioClase = Carbon::parse($request->fecha . ' ' . $horaInicio);
            $finClase = Carbon::parse($request->fecha . ' ' . $horaFin);

            $suspensionesActivas = EstudianteSuspension::whereIn('id_estudiante', $estudiantesValidos)
                ->where('estado', 1)
                ->where('fecha_inicio', '<=', $finClase)
                ->where('fecha_fin', '>=', $inicioClase)
                ->get()
                ->keyBy('id_estudiante');

            $licenciasActivas = EstudianteLicencia::whereIn('id_estudiante', $estudiantesValidos)
                ->where('estado', 1)
                ->where('fecha_inicio', '<=', $finClase)
                ->where('fecha_fin', '>=', $inicioClase)
                ->get()
                ->keyBy('id_estudiante');

            // 4. Inserción de la Tabla Cabecera (Maestro)
            $asistencia = new EstudianteAsistencia();
            $asistencia->id_lista_asignatura = $request->id_lista_asignatura;
            $asistencia->id_horario_asignatura = $request->id_horario;
            $asistencia->es_horario_no_regular = $esHorarioNoRegular ? 1 : null;
            $asistencia->es_horario_invierno = $esHorarioInvierno ? 1 : 0;
            $asistencia->fecha = $request->fecha;
            $asistencia->justificacion_otros = $esModoOtros ? $request->justificacion_otros : null;
            $asistencia->creado_por = auth()->id();
            $asistencia->ip = $request->ip();
            $asistencia->dispositivo = $request->userAgent();
            $asistencia->save();

            $detallesAsistencia = [];

            // 5. Procesamiento y Sobreescritura Automática de Detalles
            foreach ($request->estudiantes as $estudianteReq) {
                $idEstudiante = $estudianteReq['id_estudiante'];

                // Ignorar manipulaciones del frontend si inyectan un ID que no es del curso
                if (!in_array($idEstudiante, $estudiantesValidos)) {
                    continue;
                }

                // Si la clase fue declarada como OTROS, por defecto el alumno es OTROS (salvo que tenga licencia)
                $tipoAsistencia = $esModoOtros ? 'OTROS' : $estudianteReq['tipo'];
                $idLicencia = null;
                $idSuspension = null;
                $tiempoAtraso = $estudianteReq['tiempo_atraso'] ?? 0;
                $justificacionPermiso = isset($estudianteReq['justificacion_permiso'])
                    ? trim($estudianteReq['justificacion_permiso'])
                    : null;

                // Regla de Negocio (Prioridad): SUSPENDIDO > LICENCIA > OTROS > Estados individuales
                if (isset($suspensionesActivas[$idEstudiante])) {
                    $tipoAsistencia = 'SUSPENDIDO';
                    $idSuspension = $suspensionesActivas[$idEstudiante]->id_estudiante_suspension;
                    $tiempoAtraso = 0;
                    $justificacionPermiso = null;
                } elseif (isset($licenciasActivas[$idEstudiante])) {
                    $tipoAsistencia = 'LICENCIA';
                    $idLicencia = $licenciasActivas[$idEstudiante]->id_estudiante_licencia;
                    $tiempoAtraso = 0;
                    $justificacionPermiso = null;
                } elseif (in_array($tipoAsistencia, ['SUSPENDIDO', 'LICENCIA'])) {
                    // Resguardo si el frontend envía SUSPENDIDO o LICENCIA sin registro activo vigente
                    $tipoAsistencia = $esModoOtros ? 'OTROS' : 'FALTA';
                }

                // Consistencia de datos: Forzar 0 si el tipo final no es un Atraso ('ATRASO')
                if ($tipoAsistencia !== 'ATRASO') {
                    $tiempoAtraso = 0;
                }

                // Consistencia de datos: Forzar null si el tipo final no es un Permiso ('PERMISO')
                if ($tipoAsistencia !== 'PERMISO' || $justificacionPermiso === '') {
                    $justificacionPermiso = null;
                }

                $detallesAsistencia[] = [
                    'id_estudiante_asistencia' => $asistencia->id_estudiante_asistencia,
                    'id_estudiante' => $idEstudiante,
                    'tipo' => $tipoAsistencia,
                    'tiempo_atraso' => $tiempoAtraso,
                    'justificacion_permiso' => $justificacionPermiso,
                    'id_estudiante_licencia' => $idLicencia,
                    'id_estudiante_suspension' => $idSuspension,
                ];
            }

            // 6. Inserción masiva de Detalles (Muchos a Muchos)
            DB::table('detalles_estudiantes_asistencias')->insert($detallesAsistencia);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'La lista de asistencia ha sido guardada correctamente.',
                'data' => $asistencia
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error crítico al guardar la asistencia: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id_estudiante_asistencia)
    {
        // Cargamos la asistencia junto con su lista, asignatura y el periodo correspondiente
        $asistencia = EstudianteAsistencia::with(['lista_asignatura.periodo', 'lista_asignatura.asignatura'])->findOrFail($id_estudiante_asistencia);

        $this->authorize('update', $asistencia);

        $periodo = $asistencia->lista_asignatura?->periodo;

        if ($periodo->estado !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede modificar asistencias cuyo periodo no está activo.'
            ], 422);
        }

        if (!$periodo || !$periodo->fecha_inicio || !$periodo->fecha_fin) {
            return response()->json([
                'success' => false,
                'message' => 'El periodo académico asociado a esta asistencia no tiene configuradas sus fechas de inicio y fin.'
            ], 422);
        }

        // Para que la validación funcione correctamente, agregamos el id_estudiante_asistencia al request
        $request->merge([
            'id_estudiante_asistencia' => $id_estudiante_asistencia,
        ]);

        $request->validate([
            'id_estudiante_asistencia' => 'required|integer|exists:estudiantes_asistencias,id_estudiante_asistencia',
            'id_horario' => 'required|integer|exists:horarios_asignaturas,id_horario_asignatura',
            'es_horario_no_regular' => 'nullable|boolean',
            'fecha' => [
                'required',
                'date',
                'before_or_equal:today',
                'after_or_equal:' . $periodo->fecha_inicio,
                'before_or_equal:' . $periodo->fecha_fin,
            ],
            'justificacion_otros' => 'nullable|string|in:ACTIVIDAD CURRICULAR,ACTIVIDAD EXTRACURRICULAR',
            'estudiantes' => 'required|array|min:1',
            'estudiantes.*.id_estudiante' => 'required|integer|exists:estudiantes,id_estudiante',
            'estudiantes.*.tipo' => 'required|string|in:PRESENTE,FALTA,ATRASO,LICENCIA,PERMISO,OTROS,SUSPENDIDO',
            'estudiantes.*.tiempo_atraso' => 'nullable|integer|min:0|max:60',
            'estudiantes.*.justificacion_permiso' => 'required_if:estudiantes.*.tipo,PERMISO|nullable|string|max:100',
            'estudiantes.*.id_estudiante_licencia' => 'nullable|integer|exists:estudiantes_licencias,id_estudiante_licencia',
            'estudiantes.*.id_estudiante_suspension' => 'nullable|integer|exists:estudiantes_suspensiones,id_estudiante_suspension',
        ], [
            'fecha.after_or_equal' => "La fecha seleccionada no puede ser anterior al inicio del periodo ({$periodo->periodo}: {$periodo->fecha_inicio}).",
            'fecha.before_or_equal' => "La fecha seleccionada debe estar dentro del periodo ({$periodo->periodo}: hasta {$periodo->fecha_fin}) y no superar la fecha actual.",
            'estudiantes.*.justificacion_permiso.required_if' => 'Debe ingresar una justificación para cada estudiante marcado con PERMISO.',
            'estudiantes.*.justificacion_permiso.max' => 'La justificación del permiso no puede exceder los 100 caracteres.',
        ]);

        $esHorarioNoRegular = $request->boolean('es_horario_no_regular');
        $horario = HorarioAsignatura::findOrFail($request->id_horario);
        $asignatura = $asistencia->lista_asignatura->asignatura;

        // Validar que el horario pertenezca a la misma gestión del periodo de la asistencia
        if ((int) $horario->id_gestion !== (int) $periodo->id_gestion) {
            return response()->json([
                'success' => false,
                'message' => 'El horario seleccionado no corresponde a la gestión del periodo académico de esta asistencia.'
            ], 422);
        }

        // Validación de integridad del horario seleccionado (Regular vs No Regular)
        if ($esHorarioNoRegular) {
            if ((int) $horario->id_nivel !== (int) $asignatura->id_nivel) {
                return response()->json([
                    'success' => false,
                    'message' => 'El horario no regular seleccionado no pertenece al nivel académico de la asignatura.'
                ], 422);
            }
        } else {
            $diaSemanaFecha = Carbon::parse($request->fecha)->dayOfWeekIso;
            $perteneceHorarioRegular = DB::table('detalles_horarios_asignaturas')
                ->where('id_asignatura', $asignatura->id_asignatura)
                ->where('id_horario_asignatura', $request->id_horario)
                ->where('dia_semana', $diaSemanaFecha)
                ->exists();

            if (!$perteneceHorarioRegular) {
                return response()->json([
                    'success' => false,
                    'message' => 'El horario seleccionado no corresponde al horario regular de la asignatura para el día de la fecha indicada.'
                ], 422);
            }
        }

        // Validación de Regla de Negocio para "OTROS"
        $tiposEnviados = collect($request->estudiantes)->pluck('tipo');
        $esModoOtros = $tiposEnviados->contains('OTROS') || $request->filled('justificacion_otros');

        if ($esModoOtros) {
            if (!$request->filled('justificacion_otros')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Debe seleccionar una justificación obligatoria (ACTIVIDAD CURRICULAR o ACTIVIDAD EXTRACURRICULAR) cuando el tipo de asistencia es OTROS.'
                ], 422);
            }

            $tiposInvalidosEnOtros = $tiposEnviados->diff(['OTROS', 'LICENCIA', 'SUSPENDIDO']);
            if ($tiposInvalidosEnOtros->isNotEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cuando la asistencia es de tipo OTROS, engloba a toda la clase y no puede combinarse con Presentes, Faltas, Atrasos o Permisos.'
                ], 422);
            }
        }

        // 1. Validación de Duplicidad excluyendo el registro actual
        $existeAsistencia = EstudianteAsistencia::where('id_lista_asignatura', $asistencia->id_lista_asignatura)
            ->where('id_horario_asignatura', $request->id_horario)
            ->where('fecha', $request->fecha)
            ->where('id_estudiante_asistencia', '!=', $id_estudiante_asistencia)
            ->exists();

        if ($existeAsistencia) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe otro registro de asistencia para esta materia, horario y fecha.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // 2. Seguridad: Validar que los estudiantes pertenecen realmente a la lista
            $lista = ListaAsignatura::with('estudiantes')->findOrFail($asistencia->id_lista_asignatura);
            $estudiantesValidos = $lista->estudiantes->pluck('id_estudiante')->toArray();

            // 3. Preparar cruce exacto de fechas con suspensiones y licencias (2 consultas en lote)
            $esHorarioInvierno = (bool) $asistencia->es_horario_invierno;

            $horaInicio = ($esHorarioInvierno && !empty($horario->hora_inicio_invierno))
                ? $horario->hora_inicio_invierno
                : $horario->hora_inicio;

            $horaFin = ($esHorarioInvierno && !empty($horario->hora_fin_invierno))
                ? $horario->hora_fin_invierno
                : $horario->hora_fin;

            $inicioClase = Carbon::parse($request->fecha . ' ' . $horaInicio);
            $finClase = Carbon::parse($request->fecha . ' ' . $horaFin);

            $suspensionesActivas = EstudianteSuspension::whereIn('id_estudiante', $estudiantesValidos)
                ->where('estado', 1)
                ->where('fecha_inicio', '<=', $finClase)
                ->where('fecha_fin', '>=', $inicioClase)
                ->get()
                ->keyBy('id_estudiante');

            $licenciasActivas = EstudianteLicencia::whereIn('id_estudiante', $estudiantesValidos)
                ->where('estado', 1)
                ->where('fecha_inicio', '<=', $finClase)
                ->where('fecha_fin', '>=', $inicioClase)
                ->get()
                ->keyBy('id_estudiante');

            // 4. Actualización de la Tabla Cabecera (Maestro)
            $asistencia->id_horario_asignatura = $request->id_horario;
            $asistencia->es_horario_no_regular = $esHorarioNoRegular ? 1 : null;
            $asistencia->fecha = $request->fecha;
            $asistencia->justificacion_otros = $esModoOtros ? $request->justificacion_otros : null;
            $asistencia->modificado_por = auth()->id();
            $asistencia->ip = $request->ip();
            $asistencia->dispositivo = $request->userAgent();
            $asistencia->save();

            // 5. Eliminar detalles anteriores (para reinsertar limpios)
            DB::table('detalles_estudiantes_asistencias')
                ->where('id_estudiante_asistencia', $asistencia->id_estudiante_asistencia)
                ->delete();

            $detallesAsistencia = [];

            // 6. Procesamiento y Sobreescritura Automática de Detalles
            foreach ($request->estudiantes as $estudianteReq) {
                $idEstudiante = $estudianteReq['id_estudiante'];

                // Ignorar manipulaciones del frontend
                if (!in_array($idEstudiante, $estudiantesValidos)) {
                    continue;
                }

                $tipoAsistencia = $esModoOtros ? 'OTROS' : $estudianteReq['tipo'];
                $idLicencia = null;
                $idSuspension = null;
                $tiempoAtraso = $estudianteReq['tiempo_atraso'] ?? 0;
                $justificacionPermiso = isset($estudianteReq['justificacion_permiso'])
                    ? trim($estudianteReq['justificacion_permiso'])
                    : null;

                // Regla de Negocio (Prioridad): SUSPENDIDO > LICENCIA > OTROS > Estados individuales
                if (isset($suspensionesActivas[$idEstudiante])) {
                    $tipoAsistencia = 'SUSPENDIDO';
                    $idSuspension = $suspensionesActivas[$idEstudiante]->id_estudiante_suspension;
                    $tiempoAtraso = 0;
                    $justificacionPermiso = null;
                } elseif (isset($licenciasActivas[$idEstudiante])) {
                    $tipoAsistencia = 'LICENCIA';
                    $idLicencia = $licenciasActivas[$idEstudiante]->id_estudiante_licencia;
                    $tiempoAtraso = 0;
                    $justificacionPermiso = null;
                } elseif (in_array($tipoAsistencia, ['SUSPENDIDO', 'LICENCIA'])) {
                    $tipoAsistencia = $esModoOtros ? 'OTROS' : 'FALTA';
                }

                // Consistencia de datos: Forzar 0 si el tipo final no es un Atraso ('ATRASO')
                if ($tipoAsistencia !== 'ATRASO') {
                    $tiempoAtraso = 0;
                }

                // Consistencia de datos: Forzar null si el tipo final no es un Permiso ('PERMISO')
                if ($tipoAsistencia !== 'PERMISO' || $justificacionPermiso === '') {
                    $justificacionPermiso = null;
                }

                $detallesAsistencia[] = [
                    'id_estudiante_asistencia' => $asistencia->id_estudiante_asistencia,
                    'id_estudiante' => $idEstudiante,
                    'tipo' => $tipoAsistencia,
                    'tiempo_atraso' => $tiempoAtraso,
                    'justificacion_permiso' => $justificacionPermiso,
                    'id_estudiante_licencia' => $idLicencia,
                    'id_estudiante_suspension' => $idSuspension,
                ];
            }

            // 7. Inserción masiva de Nuevos Detalles
            DB::table('detalles_estudiantes_asistencias')->insert($detallesAsistencia);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'La lista de asistencia ha sido actualizada correctamente.',
                'data' => $asistencia
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error crítico al actualizar la asistencia: ' . $e->getMessage(),
            ], 500);
        }
    }
}
