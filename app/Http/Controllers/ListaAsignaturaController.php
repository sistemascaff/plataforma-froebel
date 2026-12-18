<?php

namespace App\Http\Controllers;

use App\Models\Colegio;
use App\Models\Coordinacion;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\DetalleListaAsignatura;
use App\Models\Estudiante;
use App\Models\EstudianteAsistencia;
use App\Models\Gestion;
use App\Models\ListaAsignatura;
use App\Models\Nivel;
use App\Models\Periodo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ListaAsignaturaController extends Controller
{
    public function view_index()
    {
        $this->authorize('viewAny', ListaAsignatura::class);

        $tipo_perfil = Auth::user()->persona?->tipo_perfil;
        $filtros = [];

        $niveles = (new Nivel())->get_all_niveles();
        $coordinaciones = (new Coordinacion())->get_all_coordinaciones();
        $docentes = (new Docente())->get_all_docentes();
        $gestiones = (new Gestion())->get_all_gestiones();
        $periodos = (new Periodo())->get_all_periodos();

        if ($tipo_perfil === 'DIRECTOR DE NIVEL') {
            $filtros['nivel'] = Auth::user()->persona?->docente?->id_nivel;
            $cursos = (new Curso())->get_cursos($filtros);
        } else {
            $cursos = (new Curso())->get_all_cursos();
        }

        return view('listas_asignaturas.index', [
            'head_title' => 'LISTAS DE ASIGNATURAS',
            'niveles' => $niveles,
            'coordinaciones' => $coordinaciones,
            'docentes' => $docentes,
            'cursos' => $cursos,
            'gestiones' => $gestiones,
            'periodos' => $periodos
        ]);
    }

    public function view_details(int $id_lista_asignatura)
    {
        // 1. Obtener la lista y cargar los estudiantes ordenados alfabéticamente
        $lista_asignatura = (new ListaAsignatura())->get_lista_asignatura($id_lista_asignatura);

        $this->authorize('view', $lista_asignatura);

        // Forzamos la carga (o recarga) de estudiantes con ordenamiento por la tabla 'personas'
        $lista_asignatura->load([
            'estudiantes' => function ($query) {
                $query->join('personas', 'estudiantes.id_persona', '=', 'personas.id_persona')
                    ->orderBy('personas.apellido_paterno', 'asc')
                    ->orderBy('personas.apellido_materno', 'asc')
                    ->orderBy('personas.nombres', 'asc')
                    ->select('estudiantes.*'); // Evita colisión de IDs de tablas
            },
            'estudiantes.persona.usuario',
            'estudiantes.curso'
        ]);

        $asignatura = $lista_asignatura->asignatura;
        $periodo = $lista_asignatura->periodo->periodo;
        $anio_gestion = $lista_asignatura->periodo->gestion->anio;
        $anio_actual = date('Y'); // Obtiene el año actual del sistema

        $cambios = []; // Array para registrar los mensajes de cambios

        // 2. Validar que la lista sea de la gestión actual y el periodo esté activo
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

                // A.2 LIMPIEZA AJENOS
                $ajenosAEliminar = DetalleListaAsignatura::with('estudiante.persona', 'estudiante.curso')
                    ->where('id_lista_asignatura', $id_lista_asignatura)
                    ->whereHas('estudiante', fn($q) => $q->where('id_curso', '!=', $asignatura->id_curso))
                    ->get();

                if ($ajenosAEliminar->isNotEmpty()) {
                    foreach ($ajenosAEliminar as $detalle) {
                        $persona = $detalle->estudiante->persona;
                        $cursoErroneo = $detalle->estudiante->curso->curso ?? 'Otro curso';
                        $cambios[] = "<p class='text-danger mb-2'><i class='fa-solid fa-user-slash me-2'></i> Se ha retirado a <b>{$persona->apellidos_nombres}</b> porque pertenece a <b>{$cursoErroneo}</b> y la asignatura ahora es exclusiva de otro curso.</p>";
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

            // 3. Recargar las relaciones obligatoriamente aplicando SIEMPRE el orden alfabético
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
        }

        // Obtención de cursos solo si la asignatura es mixta
        $cursos = collect();
        if ($asignatura->tipo_bloque === 'mixto') {
            $tipo_perfil = Auth::user()->persona?->tipo_perfil;
            $filtros = [];
            if ($tipo_perfil === 'DIRECTOR DE NIVEL') {
                $filtros['nivel'] = Auth::user()->persona?->docente?->id_nivel;
                $cursos = (new Curso())->get_cursos($filtros);
            } else {
                $cursos = (new Curso())->get_all_cursos();
            }
        }

        $nombre_asignatura = $asignatura->asignatura;

        $listas_combinables = $this->obtener_listas_hermanas_combinables($lista_asignatura);

        return view('listas_asignaturas.details', [
            'head_title'         => "LISTA DE $nombre_asignatura | $anio_gestion - $periodo",
            'lista_asignatura'   => $lista_asignatura,
            'cambios'            => $cambios,
            'cursos'             => $cursos,
            'listas_combinables' => $listas_combinables,
        ]);
    }

    public function listar(Request $request)
    {
        $this->authorize('viewAny', ListaAsignatura::class);

        $tipo_perfil = Auth::user()->persona?->tipo_perfil;
        $filtros = [];

        // Filtros dinámicos (Desde la vista)
        if ($request->filled('id_nivel')) {
            $filtros['nivel'] = $request->id_nivel;
        }
        if ($request->filled('id_coordinacion')) {
            $filtros['coordinacion'] = $request->id_coordinacion;
        }
        if ($request->filled('id_curso')) {
            $filtros['curso'] = $request->id_curso;
        }
        if ($request->filled('tipo_calificacion')) {
            $filtros['tipo_calificacion'] = $request->tipo_calificacion;
        }
        if ($request->filled('tipo_bloque')) {
            $filtros['tipo_bloque'] = $request->tipo_bloque;
        }
        if ($request->filled('id_docente')) {
            $filtros['docente'] = $request->id_docente;
        }
        if ($request->filled('id_gestion')) {
            $filtros['gestion'] = $request->id_gestion;
        }
        if ($request->filled('id_periodo')) {
            $filtros['periodo'] = $request->id_periodo;
        }

        // Sobrescribimos el filtro obligatorio según el perfil del usuario autenticado
        if ($tipo_perfil === 'DIRECTOR DE NIVEL') {
            $filtros['nivel'] = Auth::user()->persona?->docente?->id_nivel;
        } elseif ($tipo_perfil === 'COORDINADOR') {
            $filtros['coordinacion'] = Auth::user()->persona?->docente?->id_coordinacion;
        } elseif ($tipo_perfil === 'DOCENTE') {
            $filtros['docente'] = Auth::user()->persona?->docente?->id_docente;
        }

        // Si hay algún filtro activo (o restricción de rol), usamos la consulta filtrada
        if (!empty($filtros)) {
            $listas_asignaturas = (new ListaAsignatura())->get_listas_asignaturas($filtros);
        } else {
            $listas_asignaturas = (new ListaAsignatura())->get_all_listas_asignaturas();
        }

        return response()->json([
            'data' => $listas_asignaturas,
        ]);
    }

    public function mostrar(Request $request)
    {
        $lista_asignatura = (new ListaAsignatura())->get_lista_asignatura($request->lista_asignatura);

        $this->authorize('view', $lista_asignatura);

        return response()->json([
            'data' => $lista_asignatura
        ]);
    }

    public function update(Request $request)
    {
        // Permite que 'estudiantes' sea nullable por si envían la lista vacía (borraron a todos)
        $request->validate([
            'id_lista_asignatura' => 'required|exists:listas_asignaturas,id_lista_asignatura',
            'estudiantes' => 'nullable|array',
            'estudiantes.*' => 'exists:estudiantes,id_estudiante'
        ]);

        $lista_asignatura = (new ListaAsignatura())->get_lista_asignatura($request->id_lista_asignatura);

        $this->authorize('update', $lista_asignatura);

        if ($lista_asignatura->asignatura->tipo_bloque !== 'mixto') {
            return response()->json(['success' => false, 'message' => 'La lista de asignatura no es de tipo mixto.'], 400);
        }

        // 1. Extraer los IDs actuales de la BD y los nuevos del Request
        $estudiantes_actuales = DetalleListaAsignatura::where('id_lista_asignatura', $request->id_lista_asignatura)
            ->pluck('id_estudiante')
            ->toArray();

        $estudiantes_nuevos = $request->estudiantes ?? []; // Si es null, lo tratamos como array vacío

        // 2. Calcular las diferencias (Magia de PHP)
        $agregar = array_diff($estudiantes_nuevos, $estudiantes_actuales);
        $eliminar = array_diff($estudiantes_actuales, $estudiantes_nuevos);

        // 3. Ejecutar la eliminación masiva
        if (!empty($eliminar)) {
            DetalleListaAsignatura::where('id_lista_asignatura', $request->id_lista_asignatura)
                ->whereIn('id_estudiante', $eliminar)
                ->delete();
        }

        // 4. Ejecutar la inserción masiva
        if (!empty($agregar)) {
            $nuevosDetalles = [];
            foreach ($agregar as $id_estudiante) {
                $nuevosDetalles[] = [
                    'id_lista_asignatura' => $request->id_lista_asignatura,
                    'id_estudiante'       => $id_estudiante,
                ];
            }
            DetalleListaAsignatura::insert($nuevosDetalles);
        }

        // ====================================================================
        // 5. LÓGICA DE REPLICACIÓN PARA PERIODOS SUCESIVOS
        // ====================================================================
        $periodosReplicados = []; // Array para capturar los nombres de los periodos llenados

        // Solo intentamos replicar si la lista resultante no está vacía
        if (!empty($estudiantes_nuevos)) {

            // Obtenemos los parámetros del periodo actual
            $idGestionActual = $lista_asignatura->periodo->id_gestion;
            $posicionActual = $lista_asignatura->periodo->posicion_ordinal;
            $idAsignatura = $lista_asignatura->id_asignatura;

            // Buscamos listas de la misma asignatura, misma gestión, pero periodos posteriores
            $listasSucesivas = ListaAsignatura::with('periodo') // Añadimos with('periodo') para poder leer su nombre
                ->where('id_asignatura', $idAsignatura)
                ->whereHas('periodo', function ($query) use ($idGestionActual, $posicionActual) {
                    $query->where('id_gestion', $idGestionActual)
                        ->where('posicion_ordinal', '>', $posicionActual);
                })
                ->get();

            if ($listasSucesivas->isNotEmpty()) {
                foreach ($listasSucesivas as $listaSucesiva) {
                    // Verificamos si la lista sucesiva está completamente vacía
                    $cantidadInscritos = DetalleListaAsignatura::where('id_lista_asignatura', $listaSucesiva->id_lista_asignatura)->count();

                    if ($cantidadInscritos === 0) {
                        $detallesSucesivos = [];
                        foreach ($estudiantes_nuevos as $id_estudiante) {
                            $detallesSucesivos[] = [
                                'id_lista_asignatura' => $listaSucesiva->id_lista_asignatura,
                                'id_estudiante'       => $id_estudiante,
                            ];
                        }
                        // Inserción masiva optimizada para el periodo posterior
                        DetalleListaAsignatura::insert($detallesSucesivos);

                        // Registramos el periodo afectado para notificar al frontend
                        $periodosReplicados[] = "<b>{$listaSucesiva->periodo->periodo}</b>";
                    }
                }
            }
        }

        // ====================================================================
        // 6. PREPARAR EL MENSAJE FINAL
        // ====================================================================
        $mensajeFinal = 'La lista de estudiantes se ha actualizado correctamente.';

        // Si el array tiene elementos, concatenamos el mensaje adicional
        if (!empty($periodosReplicados)) {
            // Unimos los periodos con " y " (ej. "SEGUNDO TRIMESTRE y TERCER TRIMESTRE")
            $nombresPeriodos = implode(' y ', $periodosReplicados);
            $mensajeFinal .= "<br><br><i class='fa-solid fa-clone text-info me-1'></i>Además, se han llenado automáticamente las listas de: {$nombresPeriodos}.";
        }

        return response()->json([
            'success' => true,
            'message' => $mensajeFinal,
        ]);
    }

    public function actualizar_docente(Request $request)
    {
        $request->validate([
            'docente' => 'nullable|exists:docentes,id_docente',
        ]);

        // Regla especial fuera de la política: Los docentes no pueden modificar el docente asignado a la lista
        if (Auth::user()->persona?->tipo_perfil === 'DOCENTE') {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: Los docentes no pueden modificar el docente asignado a la lista.'
            ], 403);
        }

        $lista_asignatura = (new ListaAsignatura())->get_lista_asignatura($request->lista_asignatura);

        $this->authorize('update', $lista_asignatura);

        $idUsuario = auth()->id();
        $ip = $request->ip();
        $dispositivo = $request->userAgent();

        $periodosReplicados = [];
        $idsReplicados = [];

        DB::transaction(function () use ($request, $lista_asignatura, $idUsuario, $ip, $dispositivo, &$periodosReplicados, &$idsReplicados) {
            // 1. Actualizar la lista seleccionada
            $lista_asignatura->id_docente = $request->docente;
            $lista_asignatura->modificado_por = $idUsuario;
            $lista_asignatura->ip = $ip;
            $lista_asignatura->dispositivo = $dispositivo;
            $lista_asignatura->save();

            // 2. Replicar a periodos sucesivos de la misma gestión SOLO si se asignó un docente (no null)
            if (!is_null($request->docente)) {
                $idGestionActual = $lista_asignatura->periodo->id_gestion;
                $posicionActual  = $lista_asignatura->periodo->posicion_ordinal;
                $idAsignatura    = $lista_asignatura->id_asignatura;

                // Buscar listas hermanas posteriores que aún no tengan docente asignado
                $listasSucesivas = ListaAsignatura::with('periodo:id_periodo,periodo,posicion_ordinal')
                    ->where('id_asignatura', $idAsignatura)
                    ->whereNull('id_docente')
                    ->whereHas('periodo', function ($query) use ($idGestionActual, $posicionActual) {
                        $query->where('id_gestion', $idGestionActual)
                            ->where('posicion_ordinal', '>', $posicionActual);
                    })
                    ->get()
                    ->sortBy(fn($lista) => $lista->periodo->posicion_ordinal);

                if ($listasSucesivas->isNotEmpty()) {
                    $idsSucesivas = $listasSucesivas->pluck('id_lista_asignatura')->toArray();
                    $idsReplicados = $idsSucesivas;

                    // Actualización masiva en una sola consulta SQL
                    ListaAsignatura::whereIn('id_lista_asignatura', $idsSucesivas)->update([
                        'id_docente'     => $request->docente,
                        'modificado_por' => $idUsuario,
                        'ip'             => $ip,
                        'dispositivo'    => $dispositivo,
                    ]);

                    foreach ($listasSucesivas as $listaSucesiva) {
                        $periodosReplicados[] = "<b>{$listaSucesiva->periodo->periodo}</b>";
                    }
                }
            }
        });

        $nuevoDocente = $lista_asignatura->docente()->with('persona')->first();

        $mensajeFinal = 'El/la docente de la lista seleccionada se ha actualizado correctamente.';
        if (!empty($periodosReplicados)) {
            $nombresPeriodos = implode(' y ', $periodosReplicados);
            $mensajeFinal .= "<br><br><i class='fa-solid fa-clone text-info me-1'></i> Además, se ha asignado automáticamente en: {$nombresPeriodos}.";
        }

        return response()->json([
            'success'           => true,
            'message'           => $mensajeFinal,
            'lista_asignatura'  => $lista_asignatura,
            'nuevoDocente'      => $nuevoDocente,
            'replicado'         => !empty($periodosReplicados),
            'ids_replicados'   => $idsReplicados,
        ]);
    }

    public function importar_cursos(Request $request, int $id_lista_asignatura)
    {
        $request->validate([
            'cursos' => 'required|array|min:1',
            'cursos.*' => 'exists:cursos,id_curso'
        ], [
            'cursos.required' => 'Debe seleccionar al menos un curso.',
            'cursos.min' => 'Debe seleccionar al menos un curso.'
        ]);

        $lista_asignatura = (new ListaAsignatura())->get_lista_asignatura($id_lista_asignatura);
        $this->authorize('update', $lista_asignatura);

        if ($lista_asignatura->asignatura->tipo_bloque !== 'mixto') {
            return response()->json(['success' => false, 'message' => 'Esta acción solo está disponible para listas mixtas.'], 400);
        }

        // 1. IDs ya existentes en la lista
        $existentesIds = DetalleListaAsignatura::where('id_lista_asignatura', $id_lista_asignatura)
            ->pluck('id_estudiante')
            ->toArray();

        // 2. Buscar estudiantes activos de los cursos seleccionados que NO estén ya en la lista
        $estudiantesAInsertar = Estudiante::whereIn('id_curso', $request->cursos)
            ->where('estado', 1)
            ->whereNotIn('id_estudiante', $existentesIds)
            ->pluck('id_estudiante')
            ->toArray();

        if (empty($estudiantesAInsertar)) {
            return response()->json([
                'success' => false,
                'message' => 'Los estudiantes de los cursos seleccionados ya se encuentran agregados en esta lista.'
            ], 422);
        }

        // 3. Inserción masiva en la lista actual
        $detalles = [];
        foreach ($estudiantesAInsertar as $id_estudiante) {
            $detalles[] = [
                'id_lista_asignatura' => $id_lista_asignatura,
                'id_estudiante'       => $id_estudiante,
            ];
        }
        DetalleListaAsignatura::insert($detalles);

        // 4. Replicación en periodos posteriores si están vacíos
        $periodosReplicados = [];
        $idGestionActual = $lista_asignatura->periodo->id_gestion;
        $posicionActual = $lista_asignatura->periodo->posicion_ordinal;
        $idAsignatura = $lista_asignatura->id_asignatura;

        $listasSucesivas = ListaAsignatura::with('periodo')
            ->where('id_asignatura', $idAsignatura)
            ->whereHas('periodo', function ($query) use ($idGestionActual, $posicionActual) {
                $query->where('id_gestion', $idGestionActual)
                    ->where('posicion_ordinal', '>', $posicionActual);
            })
            ->get();

        if ($listasSucesivas->isNotEmpty()) {
            // Obtenemos todos los estudiantes que tiene ahora la lista completa
            $totalEstudiantesIds = DetalleListaAsignatura::where('id_lista_asignatura', $id_lista_asignatura)
                ->pluck('id_estudiante')
                ->toArray();

            foreach ($listasSucesivas as $listaSucesiva) {
                $cantidad = DetalleListaAsignatura::where('id_lista_asignatura', $listaSucesiva->id_lista_asignatura)->count();
                if ($cantidad === 0) {
                    $detallesSucesivos = [];
                    foreach ($totalEstudiantesIds as $id_est) {
                        $detallesSucesivos[] = [
                            'id_lista_asignatura' => $listaSucesiva->id_lista_asignatura,
                            'id_estudiante'       => $id_est,
                        ];
                    }
                    DetalleListaAsignatura::insert($detallesSucesivos);
                    $periodosReplicados[] = "<b>{$listaSucesiva->periodo->periodo}</b>";
                }
            }
        }

        $cantInsertados = count($estudiantesAInsertar);
        $mensaje = "Se han incorporado exitosamente {$cantInsertados} estudiantes a la lista.";
        if (!empty($periodosReplicados)) {
            $nombresPeriodos = implode(' y ', $periodosReplicados);
            $mensaje .= "<br><br><i class='fa-solid fa-clone text-info me-1'></i>Además, se han llenado automáticamente las listas de: {$nombresPeriodos}.";
        }

        return response()->json([
            'success' => true,
            'message' => $mensaje
        ]);
    }

    public function horario_docente(Request $request)
    {
        $tipo_perfil = Auth::user()->persona?->tipo_perfil;

        if ($tipo_perfil === 'DOCENTE') {
            $id_docente = Auth::user()->persona?->docente?->id_docente;
        } else {
            $id_docente = $request->id_docente;
        }

        if (!$id_docente) {
            return response()->json([
                'success' => false,
                'message' => 'El usuario no tiene un perfil de docente asignado.'
            ], 403);
        }

        $now = now();
        $fecha_hoy = $now->format('Y-m-d');

        // La semana inicia en Lunes
        $inicio_semana = $now->copy()->startOfWeek()->format('Y-m-d');
        $fin_semana = $now->copy()->endOfWeek()->format('Y-m-d');

        $es_horario_invierno = (bool) Colegio::where('id_colegio', 1)->value('horario_invierno');

        $listas = (new ListaAsignatura())->get_horario_semanal_docente($id_docente, $fecha_hoy, $inicio_semana, $fin_semana, $es_horario_invierno);

        // Obtenemos el nombre del periodo si hay listas, de lo contrario mostramos un fallback
        $periodo_actual = $listas->first()?->periodo?->periodo ?? 'SIN PERIODO ACTIVO';

        return response()->json([
            'success'             => true,
            'fecha_hoy'           => $fecha_hoy,
            'fecha_inicio_semana' => $inicio_semana,
            'periodo_actual'      => $periodo_actual,
            'es_horario_invierno' => $es_horario_invierno,
            'data'                => $listas
        ]);
    }

    public function horario_estudiante(Request $request)
    {
        $tipo_perfil = Auth::user()->persona?->tipo_perfil;

        if ($tipo_perfil === 'ESTUDIANTE') {
            $id_estudiante = Auth::user()->persona?->estudiante?->id_estudiante;
        } else {
            $id_estudiante = $request->id_estudiante;
        }

        if (!$id_estudiante) {
            return response()->json([
                'success' => false,
                'message' => 'El usuario no tiene un perfil de estudiante asignado o no se especificó un estudiante.'
            ], 403);
        }

        $now = now();
        $fecha_hoy = $now->format('Y-m-d');

        // La semana inicia en Lunes
        $inicio_semana = $now->copy()->startOfWeek()->format('Y-m-d');
        $fin_semana = $now->copy()->endOfWeek()->format('Y-m-d');

        $es_horario_invierno = (bool) Colegio::where('id_colegio', 1)->value('horario_invierno');

        $listas = (new ListaAsignatura())->get_horario_semanal_estudiante($id_estudiante, $fecha_hoy, $inicio_semana, $fin_semana, $es_horario_invierno);

        // Obtenemos el periodo actual evaluando que $fecha_hoy esté entre fecha_inicio y fecha_fin
        $periodo_actual = $listas->first()?->periodo?->periodo
            ?? Periodo::where('estado', 1)
            ->whereDate('fecha_inicio', '<=', $fecha_hoy)
            ->whereDate('fecha_fin', '>=', $fecha_hoy)
            ->value('periodo')
            ?? 'SIN PERIODO ACTIVO';

        return response()->json([
            'success'             => true,
            'fecha_hoy'           => $fecha_hoy,
            'fecha_inicio_semana' => $inicio_semana,
            'fin_semana'          => $fin_semana,
            'periodo_actual'      => $periodo_actual,
            'es_horario_invierno' => $es_horario_invierno,
            'data'                => $listas
        ]);
    }

    /**
     * Vista del selector en 2 pasos (Docente + Periodo -> Cursos y Asignaturas combinables).
     */
    public function view_selector_combinada()
    {
        $this->authorize('viewAny', ListaAsignatura::class);

        $tipo_perfil = Auth::user()->persona?->tipo_perfil;
        $id_docente_actual = Auth::user()->persona?->docente?->id_docente;

        $docentes = ($tipo_perfil === 'DOCENTE')
            ? collect()
            : (new Docente())->get_all_docentes();

        $periodos = (new Periodo())->get_all_periodos();

        // Periodo activo actual para preseleccionar en la vista
        $fecha_hoy = now()->format('Y-m-d');
        $periodo_actual = Periodo::where('estado', 1)
            ->whereDate('fecha_inicio', '<=', $fecha_hoy)
            ->whereDate('fecha_fin', '>=', $fecha_hoy)
            ->first();

        return view('listas_asignaturas.planilla_combinada_selector', [
            'head_title'        => 'PLANILLA COMBINADA DE ASISTENCIA',
            'tipo_perfil'       => $tipo_perfil,
            'id_docente_actual' => $id_docente_actual,
            'docentes'          => $docentes,
            'periodos'          => $periodos,
            'id_periodo_actual' => $periodo_actual?->id_periodo,
        ]);
    }

    /**
     * Endpoint AJAX (Paso 2): Devuelve los cursos donde el docente seleccionado
     * tiene 2 o más asignaturas combinables en el periodo indicado.
     */
    public function listar_combinables(Request $request)
    {
        $this->authorize('viewAny', ListaAsignatura::class);

        $tipo_perfil = Auth::user()->persona?->tipo_perfil;

        // Cero-Confianza: Si el perfil es DOCENTE, forzamos su propio id_docente
        $id_docente = ($tipo_perfil === 'DOCENTE')
            ? Auth::user()->persona?->docente?->id_docente
            : $request->input('id_docente');

        $request->merge(['id_docente' => $id_docente]);

        $request->validate([
            'id_docente' => 'required|integer|exists:docentes,id_docente',
            'id_periodo' => 'required|integer|exists:periodos,id_periodo',
        ], [
            'id_docente.required' => 'Debe seleccionar un docente.',
            'id_periodo.required' => 'Debe seleccionar un periodo académico.',
        ]);

        // Filtros por alcance de rol (consistente con ListaAsignaturaPolicy)
        $filtros = [];
        if ($tipo_perfil === 'DIRECTOR DE NIVEL') {
            $filtros['nivel'] = Auth::user()->persona?->docente?->id_nivel;
        } elseif ($tipo_perfil === 'COORDINADOR') {
            $filtros['coordinacion'] = Auth::user()->persona?->docente?->id_coordinacion;
        }

        $listas = (new ListaAsignatura())->get_listas_combinables(
            (int) $id_docente,
            (int) $request->id_periodo,
            $filtros
        );

        // Agrupar por (id_curso + id_nivel) y conservar solo grupos con 2 o más asignaturas
        $cursosAgrupados = $listas
            ->groupBy(fn($lista) => "{$lista->asignatura->id_curso}-{$lista->asignatura->id_nivel}")
            ->filter(fn($grupo) => $grupo->count() >= 2)
            ->map(function ($grupo) {
                $primera = $grupo->first();
                return [
                    'id_curso' => $primera->asignatura->id_curso,
                    'curso'    => $primera->asignatura->curso?->curso ?? 'SIN CURSO',
                    'id_nivel' => $primera->asignatura->id_nivel,
                    'nivel'    => $primera->asignatura->nivel?->nivel ?? 'SIN NIVEL',
                    'listas'   => $grupo->map(fn($lista) => [
                        'id_lista_asignatura' => $lista->id_lista_asignatura,
                        'asignatura'          => $lista->asignatura->asignatura,
                        'materia'             => $lista->asignatura->materia?->materia ?? $lista->asignatura->asignatura,
                        'abreviatura'         => $lista->asignatura->materia?->abreviatura ?? '',
                        'area'                => $lista->asignatura->area?->area ?? '',
                        'asistencias_count'   => $lista->asistencias_activas_count ?? 0,
                    ])->values()->toArray(),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data'    => $cursosAgrupados,
        ]);
    }

    /**
     * Planilla de asistencia individual (ahora soporta filtro opcional ?mes=1..12
     * y reutiliza el motor unificado).
     */
    public function view_planilla_asistencia(Request $request, int $id_lista_asignatura)
    {
        $lista_asignatura = (new ListaAsignatura())->get_datos_planilla_asistencia($id_lista_asignatura);

        $this->authorize('view', $lista_asignatura);

        $mesFiltro = $request->filled('mes') && is_numeric($request->mes) && $request->mes >= 1 && $request->mes <= 12
            ? (int) $request->mes
            : null;

        $this->sincronizar_padron_lista($lista_asignatura);

        $planillaData = $this->construir_datos_planilla(collect([$lista_asignatura]), $mesFiltro);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'data'    => $planillaData,
            ]);
        }

        $listas_combinables = $this->obtener_listas_hermanas_combinables($lista_asignatura);

        return view('listas_asignaturas.planilla_asistencia', [
            'head_title'         => "PLANILLA DE ASISTENCIA | {$lista_asignatura->asignatura->asignatura} ({$planillaData['encabezado']['gestion_periodo']})",
            'lista_asignatura'   => $lista_asignatura,
            'planilla'           => $planillaData,
            'listas_combinables' => $listas_combinables,
        ]);
    }

    /**
     * Planilla combinada de asistencia para 2 o más asignaturas del mismo docente,
     * periodo, curso, nivel y bloque 'curso'.
     */
    public function view_planilla_combinada(Request $request)
    {
        $request->validate([
            'listas'   => 'required|array|min:2',
            'listas.*' => 'required|integer|distinct|exists:listas_asignaturas,id_lista_asignatura',
            'mes'      => 'nullable|integer|min:1|max:12',
        ], [
            'listas.required' => 'Debe seleccionar al menos dos asignaturas para combinar.',
            'listas.min'      => 'Debe seleccionar al menos dos asignaturas para generar una planilla combinada.',
        ]);

        $idsListas = array_map('intval', $request->input('listas', []));
        $mesFiltro = $request->filled('mes') ? (int) $request->mes : null;

        $listas = (new ListaAsignatura())->get_listas_para_planilla_combinada($idsListas);

        if ($listas->count() < 2) {
            abort(422, 'No se encontraron al menos dos listas válidas para combinar.');
        }

        // 1. Validación Cero-Confianza: Política sobre TODAS las listas seleccionadas
        foreach ($listas as $lista) {
            $this->authorize('view', $lista);
        }

        // 2. Validación Cero-Confianza: Invariantes de combinación
        $todasBloqueCurso = $listas->every(
            fn($l) => $l->asignatura->tipo_bloque === 'curso' && !is_null($l->asignatura->id_curso)
        );
        if (!$todasBloqueCurso) {
            abort(422, 'Solo se pueden combinar asignaturas de tipo bloque "curso" con un curso asignado.');
        }

        $periodosUnicos = $listas->pluck('id_periodo')->unique();
        $docentesUnicos = $listas->pluck('id_docente')->unique();
        $cursosUnicos   = $listas->pluck('asignatura.id_curso')->unique();
        $nivelesUnicos  = $listas->pluck('asignatura.id_nivel')->unique();

        if (
            $periodosUnicos->count() !== 1 ||
            $docentesUnicos->count() !== 1 ||
            is_null($docentesUnicos->first()) ||
            $cursosUnicos->count() !== 1 ||
            $nivelesUnicos->count() !== 1
        ) {
            abort(422, 'Las asignaturas seleccionadas deben pertenecer al mismo docente, periodo, curso y nivel.');
        }

        // 3. Sincronizar el padrón de cada lista si corresponde a gestión vigente y periodo activo
        foreach ($listas as $lista) {
            $this->sincronizar_padron_lista($lista);
        }

        // 4. Construir la matriz consolidada usando el motor unificado
        $planillaData = $this->construir_datos_planilla($listas, $mesFiltro);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'data'    => $planillaData,
            ]);
        }

        $listaBase = $listas->first();
        $listas_combinables = $this->obtener_listas_hermanas_combinables($listaBase);

        return view('listas_asignaturas.planilla_asistencia', [
            'head_title'         => "PLANILLA COMBINADA | {$planillaData['encabezado']['curso']} ({$planillaData['encabezado']['gestion_periodo']})",
            'lista_asignatura'   => $listaBase,
            'planilla'           => $planillaData,
            'listas_combinables' => $listas_combinables,
        ]);
    }

    // =========================================================================
    // MÉTODOS PRIVADOS COMPARTIDOS (MOTOR DE PLANILLA DE ASISTENCIA)
    // =========================================================================

    /**
     * Sincroniza el padrón de estudiantes de una lista cuando pertenece
     * a la gestión actual y el periodo está activo.
     */
    private function sincronizar_padron_lista(ListaAsignatura $lista_asignatura): void
    {
        $asignatura   = $lista_asignatura->asignatura;
        $anio_gestion = $lista_asignatura->periodo->gestion->anio;
        $anio_actual  = date('Y');
        $id_lista     = $lista_asignatura->id_lista_asignatura;

        if ($anio_gestion != $anio_actual || $lista_asignatura->periodo->estado != 1) {
            return;
        }

        if ($asignatura->tipo_bloque === 'curso' && !is_null($asignatura->id_curso)) {
            DetalleListaAsignatura::where('id_lista_asignatura', $id_lista)
                ->whereHas('estudiante', function ($q) use ($asignatura) {
                    $q->where('estado', 0)
                        ->orWhere('id_curso', '!=', $asignatura->id_curso);
                })
                ->delete();

            $enListaIds = DetalleListaAsignatura::where('id_lista_asignatura', $id_lista)
                ->pluck('id_estudiante')
                ->toArray();

            $faltantesIds = Estudiante::where('id_curso', $asignatura->id_curso)
                ->where('estado', 1)
                ->whereNotIn('id_estudiante', $enListaIds)
                ->pluck('id_estudiante')
                ->toArray();

            if (!empty($faltantesIds)) {
                $nuevos = array_map(fn($id_est) => [
                    'id_lista_asignatura' => $id_lista,
                    'id_estudiante'       => $id_est,
                ], $faltantesIds);
                DetalleListaAsignatura::insert($nuevos);
            }
        } elseif ($asignatura->tipo_bloque === 'mixto' && is_null($asignatura->id_curso)) {
            DetalleListaAsignatura::where('id_lista_asignatura', $id_lista)
                ->whereHas('estudiante', fn($q) => $q->where('estado', 0))
                ->delete();
        }
    }

    /**
     * Retorna las listas compatibles (hermanas) para una lista dada si cumple
     * las reglas de combinación y existen al menos 2 asignaturas.
     */
    private function obtener_listas_hermanas_combinables(ListaAsignatura $lista_asignatura): Collection
    {
        $asignatura = $lista_asignatura->asignatura;

        if (
            $asignatura->tipo_bloque !== 'curso' ||
            is_null($asignatura->id_curso) ||
            is_null($lista_asignatura->id_docente)
        ) {
            return collect();
        }

        $tipo_perfil = Auth::user()->persona?->tipo_perfil;
        $filtros = ['curso' => $asignatura->id_curso];

        if ($tipo_perfil === 'DIRECTOR DE NIVEL') {
            $filtros['nivel'] = Auth::user()->persona?->docente?->id_nivel;
        } elseif ($tipo_perfil === 'COORDINADOR') {
            $filtros['coordinacion'] = Auth::user()->persona?->docente?->id_coordinacion;
        }

        $hermanas = (new ListaAsignatura())->get_listas_combinables(
            (int) $lista_asignatura->id_docente,
            (int) $lista_asignatura->id_periodo,
            $filtros
        )->filter(fn($l) => (int) $l->asignatura->id_nivel === (int) $asignatura->id_nivel)
            ->values();

        return $hermanas->count() >= 2 ? $hermanas : collect();
    }

    /**
     * Motor unificado que construye la matriz completa de la planilla
     * (meses, columnas, estudiantes, contadores y encabezado) para 1 o N listas.
     */
    private function construir_datos_planilla(Collection $listas, ?int $mesFiltro = null): array
    {
        $esCombinada = $listas->count() > 1;
        $listaBase   = $listas->first();
        $asignatura  = $listaBase->asignatura;
        $idsListas   = $listas->pluck('id_lista_asignatura')->toArray();
        $mapaListas  = $listas->keyBy('id_lista_asignatura');

        $fechaInicio = $listaBase->periodo->fecha_inicio;
        $fechaFin    = $listaBase->periodo->fecha_fin;

        // 1. Obtener asistencias unificadas dentro del rango del periodo (y filtro de mes opcional)
        $asistencias = (new ListaAsignatura())->get_asistencias_para_planilla(
            $idsListas,
            $fechaInicio,
            $fechaFin,
            $mesFiltro
        );

        // 2. Estudiantes ACTUALMENTE inscritos en cualquiera de las listas
        $idsActuales = DetalleListaAsignatura::whereIn('id_lista_asignatura', $idsListas)
            ->pluck('id_estudiante')
            ->unique()
            ->values()
            ->toArray();
        $mapaActuales = array_flip($idsActuales);

        // 3. Estudiantes HISTÓRICOS (tuvieron asistencia en el rango y luego fueron retirados)
        $idsHistoricos = $asistencias->flatMap(
            fn($asistencia) => $asistencia->detalles_estudiantes_asistencias->pluck('id_estudiante')
        )->unique()->values()->toArray();

        $todosLosIds = array_values(array_unique(array_merge($idsActuales, $idsHistoricos)));

        $estudiantesInvolucrados = collect();
        if (!empty($todosLosIds)) {
            $estudiantesInvolucrados = Estudiante::select('estudiantes.*')
                ->join('personas', 'estudiantes.id_persona', '=', 'personas.id_persona')
                ->with([
                    'persona:id_persona,apellido_paterno,apellido_materno,nombres,estado',
                    'curso:id_curso,curso,estado'
                ])
                ->whereIn('estudiantes.id_estudiante', $todosLosIds)
                ->orderBy('personas.apellido_paterno', 'ASC')
                ->orderBy('personas.apellido_materno', 'ASC')
                ->orderBy('personas.nombres', 'ASC')
                ->get();
        }

        // 4. Catálogos de etiquetas y símbolos
        $mesesNombres = [
            1 => 'ENERO',
            2 => 'FEBRERO',
            3 => 'MARZO',
            4 => 'ABRIL',
            5 => 'MAYO',
            6 => 'JUNIO',
            7 => 'JULIO',
            8 => 'AGOSTO',
            9 => 'SEPTIEMBRE',
            10 => 'OCTUBRE',
            11 => 'NOVIEMBRE',
            12 => 'DICIEMBRE',
        ];
        $diasNombres = [
            1 => 'LUNES',
            2 => 'MARTES',
            3 => 'MIÉRCOLES',
            4 => 'JUEVES',
            5 => 'VIERNES',
            6 => 'SÁBADO',
            7 => 'DOMINGO',
        ];
        $diasCortos = [
            1 => 'LUN',
            2 => 'MAR',
            3 => 'MIÉ',
            4 => 'JUE',
            5 => 'VIE',
            6 => 'SÁB',
            7 => 'DOM',
        ];
        $simbolosMapa = [
            'PRESENTE'   => '.',
            'FALTA'      => 'F',
            'ATRASO'     => 'A',
            'LICENCIA'   => 'L',
            'PERMISO'    => 'P',
            'OTROS'      => 'O',
            'SUSPENDIDO' => 'S',
        ];

        // Calcular los meses disponibles del periodo para alimentar el selector de filtro mensual
        $mesesPeriodo = [];
        if ($fechaInicio && $fechaFin) {
            $cursor = Carbon::parse($fechaInicio)->startOfMonth();
            $limite = Carbon::parse($fechaFin)->startOfMonth();
            while ($cursor->lte($limite)) {
                $numM = (int) $cursor->format('n');
                $mesesPeriodo[] = [
                    'numero' => $numM,
                    'nombre' => $mesesNombres[$numM],
                ];
                $cursor->addMonth();
            }
        }

        // 5. Construir encabezados multinivel y mapa O(1) de detalles
        $columnasClases  = [];
        $agrupacionMeses = [];
        $mapaDetalles    = [];
        $conteoPorFecha  = $asistencias->groupBy('fecha')->map->count();

        foreach ($asistencias as $asistencia) {
            $carbonFecha = Carbon::parse($asistencia->fecha);
            $numMes      = (int) $carbonFecha->format('n');
            $nombreMes   = $mesesNombres[$numMes];
            $numDia      = (int) $carbonFecha->format('N');
            $nombreDia   = $diasNombres[$numDia];
            $diaCorto    = $diasCortos[$numDia];
            $diaNumero   = $carbonFecha->format('d');
            $esHorarioInvierno   = (bool) $asistencia->es_horario_invierno;
            $horario             = $asistencia->horario_asignatura;
            $denominacionHorario = $horario?->denominacion ?? '';

            $horaInicioRaw = ($esHorarioInvierno && !empty($horario?->hora_inicio_invierno))
                ? $horario->hora_inicio_invierno
                : $horario?->hora_inicio;

            $horaFinRaw = ($esHorarioInvierno && !empty($horario?->hora_fin_invierno))
                ? $horario->hora_fin_invierno
                : $horario?->hora_fin;

            $horaInicio = $horaInicioRaw ? substr($horaInicioRaw, 0, 5) : '';
            $horaFin    = $horaFinRaw ? substr($horaFinRaw, 0, 5) : '';

            $listaOrigen        = $mapaListas->get($asistencia->id_lista_asignatura);
            $materiaAbreviatura = $listaOrigen?->asignatura?->materia?->abreviatura ?? '';
            $materiaNombre      = $listaOrigen?->asignatura?->materia?->materia ?? '';
            $asignaturaNombre   = $listaOrigen?->asignatura?->asignatura ?? '';

            if ($esCombinada) {
                $baseDia = $denominacionHorario !== '' ? "{$diaCorto} ({$denominacionHorario})" : $diaCorto;
                $etiquetaDia = $materiaAbreviatura !== '' ? "{$baseDia} - {$materiaAbreviatura}" : $baseDia;
            } else {
                $etiquetaDia = $denominacionHorario !== '' ? "{$nombreDia} ({$denominacionHorario})" : $nombreDia;
            }

            if (!isset($agrupacionMeses[$numMes])) {
                $agrupacionMeses[$numMes] = [
                    'mes'     => $nombreMes,
                    'colspan' => 0,
                ];
            }
            $agrupacionMeses[$numMes]['colspan']++;

            $columnasClases[] = [
                'id_estudiante_asistencia' => $asistencia->id_estudiante_asistencia,
                'id_lista_asignatura'      => $asistencia->id_lista_asignatura,
                'materia_abreviatura'      => $materiaAbreviatura,
                'materia_nombre'           => $materiaNombre,
                'asignatura_nombre'        => $asignaturaNombre,
                'fecha_completa'           => $carbonFecha->format('d/m/Y'),
                'mes'                      => $nombreMes,
                'dia_semana'               => $nombreDia,
                'etiqueta_dia'             => $etiquetaDia,
                'dia_numero'               => (int) $diaNumero,
                'denominacion_horario'     => $denominacionHorario,
                'hora_inicio'              => $horaInicio,
                'hora_fin'                 => $horaFin,
                'es_horario_invierno'      => $esHorarioInvierno,
                'es_horario_no_regular'    => (bool) $asistencia->es_horario_no_regular,
                'es_multiple_en_fecha'     => ($conteoPorFecha[$asistencia->fecha] ?? 1) > 1,
                'justificacion_otros'      => $asistencia->justificacion_otros,
            ];

            foreach ($asistencia->detalles_estudiantes_asistencias as $detalle) {
                $licenciaObj   = $detalle->estudiante_licencia;
                $suspensionObj = $detalle->estudiante_suspension;

                $mapaDetalles[$detalle->id_estudiante][$asistencia->id_estudiante_asistencia] = [
                    'tipo'                  => $detalle->tipo,
                    'simbolo'               => $simbolosMapa[$detalle->tipo] ?? '-',
                    'tiempo_atraso'         => $detalle->tiempo_atraso,
                    'justificacion_permiso' => $detalle->justificacion_permiso,
                    'licencia'              => $licenciaObj ? [
                        'id_estudiante_licencia' => $licenciaObj->id_estudiante_licencia,
                        'tipo'                   => ucwords(str_replace('_', ' ', $licenciaObj->tipo)),
                        'justificacion'          => $licenciaObj->justificacion,
                        'fecha_inicio'           => date('d/m/Y H:i', strtotime($licenciaObj->fecha_inicio)),
                        'fecha_fin'              => date('d/m/Y H:i', strtotime($licenciaObj->fecha_fin)),
                        'evidencia'              => $licenciaObj->evidencia,
                    ] : null,
                    'suspension'            => $suspensionObj ? [
                        'id_estudiante_suspension' => $suspensionObj->id_estudiante_suspension,
                        'motivo'                   => $suspensionObj->motivo,
                        'fecha_inicio'             => date('d/m/Y H:i', strtotime($suspensionObj->fecha_inicio)),
                        'fecha_fin'                => date('d/m/Y H:i', strtotime($suspensionObj->fecha_fin)),
                        'evidencia'                => $suspensionObj->evidencia,
                    ] : null,
                ];
            }
        }

        // 6. Construir filas de estudiantes y sus 7 contadores + TOTAL
        $filasEstudiantes = [];
        foreach ($estudiantesInvolucrados as $index => $estudiante) {
            $idEst = $estudiante->id_estudiante;
            $estaEnListaActual = isset($mapaActuales[$idEst]) && $estudiante->estado == 1;

            $contadores = [
                'PRESENTE'   => 0,
                'FALTA'      => 0,
                'ATRASO'     => 0,
                'LICENCIA'   => 0,
                'PERMISO'    => 0,
                'OTROS'      => 0,
                'SUSPENDIDO' => 0,
            ];

            $celdasAsistencia = [];

            foreach ($columnasClases as $col) {
                $idAsis = $col['id_estudiante_asistencia'];

                if (isset($mapaDetalles[$idEst][$idAsis])) {
                    $registro = $mapaDetalles[$idEst][$idAsis];
                    $tipo     = $registro['tipo'];

                    if (isset($contadores[$tipo])) {
                        $contadores[$tipo]++;
                    }

                    $celdasAsistencia[] = [
                        'id_estudiante_asistencia' => $idAsis,
                        'registrado'               => true,
                        'tipo'                     => $tipo,
                        'simbolo'                  => $registro['simbolo'],
                        'tiempo_atraso'            => $registro['tiempo_atraso'],
                        'justificacion_permiso'    => $registro['justificacion_permiso'],
                        'licencia'                 => $registro['licencia'],
                        'suspension'               => $registro['suspension'],
                    ];
                } else {
                    $celdasAsistencia[] = [
                        'id_estudiante_asistencia' => $idAsis,
                        'registrado'               => false,
                        'tipo'                     => null,
                        'simbolo'                  => '/',
                        'tiempo_atraso'            => 0,
                        'justificacion_permiso'    => null,
                        'licencia'                 => null,
                        'suspension'               => null,
                    ];
                }
            }

            // Sumatoria de todos los estados registrados del estudiante
            $contadores['TOTAL'] = array_sum($contadores);

            $filasEstudiantes[] = [
                'numero'            => $index + 1,
                'id_estudiante'     => $idEst,
                'apellidos_nombres' => $estudiante->persona->apellidos_nombres,
                'nombres_apellidos' => $estudiante->persona->nombres_apellidos,
                'curso'             => $estudiante->curso?->curso ?? 'S/C',
                'en_lista_actual'   => $estaEnListaActual,
                'estado_etiqueta'   => $estaEnListaActual ? 'ACTIVO' : 'RETIRADO',
                'asistencias'       => $celdasAsistencia,
                'totales'           => $contadores,
            ];
        }

        // 7. Encabezado Institucional (adaptado para planilla individual o combinada)
        $asignaturasIncluidas = $listas->map(fn($l) => [
            'id_lista_asignatura' => $l->id_lista_asignatura,
            'asignatura'          => $l->asignatura->asignatura,
            'materia'             => $l->asignatura->materia?->materia ?? $l->asignatura->asignatura,
            'abreviatura'         => $l->asignatura->materia?->abreviatura ?? '',
            'area'                => $l->asignatura->area?->area ?? 'SIN ÁREA',
        ])->values()->toArray();

        $areasUnicas  = $listas->pluck('asignatura.area.area')->filter()->unique()->values()->toArray();
        $camposUnicos = $listas->pluck('asignatura.area.campo.campo')->filter()->unique()->values()->toArray();

        $encabezado = [
            'unidad_educativa'      => 'FEDERICO FROEBEL',
            'gestion_periodo'       => "{$listaBase->periodo->gestion->anio} - {$listaBase->periodo->periodo}",
            'anio'                  => $listaBase->periodo->gestion->anio,
            'periodo'               => $listaBase->periodo->periodo,
            'docente'               => $listaBase->docente?->persona?->nombres_apellidos ?? 'SIN DOCENTE ASIGNADO',
            'nivel'                 => $asignatura->nivel?->nivel ?? 'SIN NIVEL',
            'area'                  => $esCombinada ? implode(', ', $areasUnicas) : ($asignatura->area?->area ?? 'SIN ÁREA'),
            'campo'                 => $esCombinada ? implode(', ', $camposUnicos) : ($asignatura->area?->campo?->campo ?? 'SIN CAMPO'),
            'curso'                 => $esCombinada ? ($asignatura->curso?->curso ?? 'SIN CURSO') : $asignatura->asignatura,
            'tipo_bloque'           => $asignatura->tipo_bloque,
            'asignaturas_incluidas' => $asignaturasIncluidas,
            'mes_filtro'            => $mesFiltro,
            'mes_filtro_nombre'     => $mesFiltro ? ($mesesNombres[$mesFiltro] ?? null) : 'TODO EL PERIODO',
        ];

        return [
            'es_combinada'        => $esCombinada,
            'id_lista_asignatura' => $listaBase->id_lista_asignatura,
            'ids_listas'          => $idsListas,
            'encabezado'          => $encabezado,
            'meses_periodo'       => $mesesPeriodo,
            'meses'               => array_values($agrupacionMeses),
            'columnas'            => $columnasClases,
            'estudiantes'         => $filasEstudiantes,
        ];
    }
}
