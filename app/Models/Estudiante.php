<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Estudiante extends Model
{
    use HasFactory;

    protected $table = 'estudiantes';
    protected $primaryKey = 'id_estudiante';

    const CREATED_AT = 'fecha_registro';
    const UPDATED_AT = 'fecha_actualizacion';

    /** Relación muchos a muchos con listas_asignaturas */
    public function listas_asignaturas()
    {
        return $this->belongsToMany(
            ListaAsignatura::class,
            'detalles_listas_asignaturas',
            'id_estudiante',
            'id_lista_asignatura'
        );
    }

    /** Relación muchos a muchos con estudiantes_asistencias */
    public function estudiantes_asistencias()
    {
        return $this->belongsToMany(
            EstudianteAsistencia::class,
            'detalles_estudiantes_asistencias', // Nombre de la tabla pivote
            'id_estudiante',                    // FK de este modelo (Estudiante) en la tabla pivote
            'id_estudiante_asistencia'          // FK del modelo relacionado en la tabla pivote
        )->withPivot(['tipo', 'tiempo_atraso', 'justificacion_permiso', 'id_estudiante_licencia', 'id_estudiante_suspension'])
            // Agregamos el prefijo de tabla para evitar ambigüedades en SQL
            ->orderBy('estudiantes_asistencias.fecha', 'DESC');
    }

    /** Relación uno a muchos con estudiantes_licencias */
    public function estudiantes_licencias()
    {
        return $this->hasMany(EstudianteLicencia::class, 'id_estudiante', 'id_estudiante')
            ->orderBy('fecha_inicio', 'DESC');
    }

    /** Relación uno a muchos con estudiantes_suspensiones */
    public function estudiantes_suspensiones()
    {
        return $this->hasMany(EstudianteSuspension::class, 'id_estudiante', 'id_estudiante')
            ->orderBy('fecha_inicio', 'DESC');
    }

    /** Relación FK con personas */
    public function persona()
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }
    /** Relación FK con cursos */
    public function curso()
    {
        return $this->belongsTo(Curso::class, 'id_curso', 'id_curso');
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

    public function get_all_estudiantes()
    {
        return $this::select('estudiantes.*') // Evita colisión de columnas
            ->join('personas', 'estudiantes.id_persona', '=', 'personas.id_persona')
            ->join('cursos', 'estudiantes.id_curso', '=', 'cursos.id_curso')
            ->join('grados', 'cursos.id_grado', '=', 'grados.id_grado')
            ->join('niveles', 'grados.id_nivel', '=', 'niveles.id_nivel')
            ->join('paralelos', 'cursos.id_paralelo', '=', 'paralelos.id_paralelo')
            ->with([
                'persona.usuario',
                'curso:id_curso,id_grado,id_paralelo,curso,estado',
                'curso.grado:id_grado,id_nivel,grado,posicion_ordinal',
                'curso.grado.nivel:id_nivel,nivel,posicion_ordinal',

                'creado:id_usuario,correo',
                'modificado:id_usuario,correo',
                'eliminado:id_usuario,correo'
            ])
            ->orderBy('niveles.posicion_ordinal', 'ASC')
            ->orderBy('grados.posicion_ordinal', 'ASC')
            ->orderBy('cursos.curso', 'ASC')
            ->orderBy('personas.apellido_paterno', 'ASC')
            ->orderBy('personas.apellido_materno', 'ASC')
            ->orderBy('personas.nombres', 'ASC')
            ->get();
    }

    public function get_estudiantes(array $filtros = [])
    {
        return $this::select('estudiantes.*')
            ->join('personas', 'estudiantes.id_persona', '=', 'personas.id_persona')
            ->join('cursos', 'estudiantes.id_curso', '=', 'cursos.id_curso')
            ->join('grados', 'cursos.id_grado', '=', 'grados.id_grado')
            ->join('niveles', 'grados.id_nivel', '=', 'niveles.id_nivel')
            ->join('paralelos', 'cursos.id_paralelo', '=', 'paralelos.id_paralelo')
            ->with([
                'persona.usuario',
                'curso:id_curso,id_grado,id_paralelo,curso,estado',
                'curso.grado:id_grado,id_nivel,grado,posicion_ordinal',
                'curso.grado.nivel:id_nivel,nivel,posicion_ordinal',

                'creado:id_usuario,correo',
                'modificado:id_usuario,correo',
                'eliminado:id_usuario,correo'
            ])
            ->when(
                $filtros['nivel'] ?? null,
                // Como ya se hizo el join con niveles se puede filtrar directamente en lugar de usar whereHas (y también es más rápido)
                fn($q, $valor) => $q->where('niveles.id_nivel', $valor)
            )
            ->when(
                $filtros['grado'] ?? null,
                fn($q, $valor) => $q->where('grados.id_grado', $valor)
            )
            ->when(
                $filtros['curso'] ?? null,
                fn($q, $valor) => $q->where('cursos.id_curso', $valor)
            )
            ->when(
                $filtros['paralelo'] ?? null,
                fn($q, $valor) => $q->where('paralelos.id_paralelo', $valor)
            )
            ->when(
                isset($filtros['estado']),
                fn($q) => $q->where('estudiantes.estado', $filtros['estado'])
            )
            ->orderBy('niveles.posicion_ordinal', 'ASC')
            ->orderBy('grados.posicion_ordinal', 'ASC')
            ->orderBy('cursos.curso', 'ASC')
            ->orderBy('personas.apellido_paterno', 'ASC')
            ->orderBy('personas.apellido_materno', 'ASC')
            ->orderBy('personas.nombres', 'ASC')
            ->get();
    }

    public function get_all_estudiantes_asignaturas()
    {
        return $this::select('estudiantes.id_estudiante', 'estudiantes.id_persona', 'estudiantes.id_curso') // Evita colisión de columnas
            ->join('personas', 'estudiantes.id_persona', '=', 'personas.id_persona')
            ->join('cursos', 'estudiantes.id_curso', '=', 'cursos.id_curso')
            ->join('grados', 'cursos.id_grado', '=', 'grados.id_grado')
            ->join('niveles', 'grados.id_nivel', '=', 'niveles.id_nivel')
            ->join('paralelos', 'cursos.id_paralelo', '=', 'paralelos.id_paralelo')
            ->with([
                'persona:id_persona,id_colegio,apellido_paterno,apellido_materno,nombres,estado',
                'persona.usuario:id_usuario,id_persona,correo',
                'curso:id_curso,curso',
            ])
            ->orderBy('niveles.posicion_ordinal', 'ASC')
            ->orderBy('grados.posicion_ordinal', 'ASC')
            ->orderBy('cursos.curso', 'ASC')
            ->orderBy('personas.apellido_paterno', 'ASC')
            ->orderBy('personas.apellido_materno', 'ASC')
            ->orderBy('personas.nombres', 'ASC')
            ->get();
    }

    public function get_estudiante($id_estudiante)
    {
        return $this::with([
            'persona:id_persona,id_colegio,apellido_paterno,apellido_materno,nombres,documento_identificacion,documento_complemento,documento_expedido,fecha_nacimiento,sexo,idioma,celular,telefono,tipo_perfil,estado',
            'persona.usuario:id_usuario,id_persona,correo,contrasenha,url_foto_perfil,codigo_recuperacion,tiene_acceso,ultima_conexion,ultimo_dispositivo,ultima_ip,estado',

            'persona.prestamos:id_prestamo_libro,id_persona,fecha_devolucion,estado,fecha_registro',
            'persona.prestamos.libros:id_libro,codigo,titulo,estado',

            'curso:id_curso,id_grado,id_paralelo,curso,estado',

            // 1. Interceptamos listas_asignaturas
            'listas_asignaturas' => function ($query) {
                $query->select(
                    'listas_asignaturas.id_lista_asignatura',
                    'listas_asignaturas.id_asignatura',
                    'listas_asignaturas.id_periodo',
                    'listas_asignaturas.id_docente',
                    'listas_asignaturas.estado'
                )
                    ->join('asignaturas', 'listas_asignaturas.id_asignatura', '=', 'asignaturas.id_asignatura')
                    ->join('periodos', 'listas_asignaturas.id_periodo', '=', 'periodos.id_periodo')
                    ->join('gestiones', 'periodos.id_gestion', '=', 'gestiones.id_gestion')
                    ->orderBy('gestiones.anio', 'DESC')
                    ->orderBy('periodos.posicion_ordinal', 'DESC')
                    ->orderBy('asignaturas.asignatura', 'ASC');
            },

            'listas_asignaturas.asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',
            'listas_asignaturas.periodo:id_periodo,id_gestion,periodo,posicion_ordinal,estado',
            'listas_asignaturas.periodo.gestion:id_gestion,anio,estado',
            'listas_asignaturas.docente:id_docente,id_persona,id_nivel,id_coordinacion,estado',
            'listas_asignaturas.docente.persona:id_persona,id_colegio,apellido_paterno,apellido_materno,nombres',

            // 2. Interceptamos estudiantes_asistencias para inyectar JOIN y Ordenamiento Compuesto
            'estudiantes_asistencias' => function ($query) {
                $query->select(
                    'estudiantes_asistencias.id_estudiante_asistencia',
                    'estudiantes_asistencias.id_lista_asignatura',
                    'estudiantes_asistencias.id_horario_asignatura',
                    'estudiantes_asistencias.fecha',
                    'estudiantes_asistencias.es_horario_no_regular',
                    'estudiantes_asistencias.es_horario_invierno',
                    'estudiantes_asistencias.estado'
                )
                    // Hacemos join con horarios para poder ordenar por su hora_inicio
                    ->join('horarios_asignaturas', 'estudiantes_asistencias.id_horario_asignatura', '=', 'horarios_asignaturas.id_horario_asignatura')

                    // Orden jerárquico
                    ->orderBy('estudiantes_asistencias.fecha', 'DESC')
                    ->orderBy('horarios_asignaturas.hora_inicio', 'DESC');
            },

            // Cargamos el resto de sub-relaciones con normalidad
            'estudiantes_asistencias.lista_asignatura:id_lista_asignatura,id_asignatura,id_periodo,id_docente,estado',
            'estudiantes_asistencias.lista_asignatura.asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',
            'estudiantes_asistencias.horario_asignatura',

            'estudiantes_licencias:id_estudiante_licencia,id_estudiante,tipo,justificacion,fecha_inicio,fecha_fin,evidencia,solicitado_por,estado,fecha_registro',
            'estudiantes_suspensiones:id_estudiante_suspension,id_estudiante,motivo,fecha_inicio,fecha_fin,estado',

            'creado:id_usuario,correo',
            'modificado:id_usuario,correo',
            'eliminado:id_usuario,correo'
        ])
            ->findOrFail($id_estudiante);
    }

    public function get_estudiante_asistencias($id_estudiante)
    {
        return $this::select('id_estudiante', 'id_persona', 'id_curso') // Solo traemos los IDs necesarios
            ->with([
                'persona:id_persona,id_colegio,apellido_paterno,apellido_materno,nombres',
                'curso:id_curso,id_grado,id_paralelo,curso',

                'estudiantes_asistencias' => function ($query) {
                    $query->select(
                        'estudiantes_asistencias.id_estudiante_asistencia',
                        'estudiantes_asistencias.id_lista_asignatura',
                        'estudiantes_asistencias.id_horario_asignatura',
                        'estudiantes_asistencias.fecha',
                        'estudiantes_asistencias.estado'
                    )
                        // Hacemos join con horarios para poder ordenar por su hora_inicio
                        ->join('horarios_asignaturas', 'estudiantes_asistencias.id_horario_asignatura', '=', 'horarios_asignaturas.id_horario_asignatura')
                        // Limitamos a las últimas 50 asistencias
                        ->limit(50)
                        // Orden jerárquico
                        ->orderBy('estudiantes_asistencias.fecha', 'DESC')
                        ->orderBy('horarios_asignaturas.hora_inicio', 'DESC');
                },

                // Cargamos el resto de sub-relaciones con normalidad
                'estudiantes_asistencias.lista_asignatura:id_lista_asignatura,id_asignatura,id_periodo,id_docente,estado',
                'estudiantes_asistencias.lista_asignatura.asignatura:id_asignatura,id_materia,id_area,id_aula,id_nivel,id_coordinacion,id_curso,asignatura,tipo_calificacion,tipo_bloque,estado',
                'estudiantes_asistencias.horario_asignatura',
            ])
            ->findOrFail($id_estudiante);
    }

    /**
     * Construye el mapa de promoción ordenado de forma descendente (de arriba hacia abajo)
     * para evitar el efecto cascada al actualizar cursos.
     */
    public function obtener_mapa_promocion(): array
    {
        // 1. Obtener todos los grados en orden jerárquico ascendente
        $gradosOrdenados = Grado::select('grados.id_grado', 'grados.grado', 'niveles.nivel')
            ->join('niveles', 'grados.id_nivel', '=', 'niveles.id_nivel')
            ->where('niveles.estado', 1)
            ->where('grados.estado', 1)
            ->orderBy('niveles.posicion_ordinal', 'ASC')
            ->orderBy('grados.posicion_ordinal', 'ASC')
            ->get()
            ->values();

        // Mapear cada id_grado a su id_grado siguiente (null si es el último grado)
        $siguienteGrado = [];
        $totalGrados = $gradosOrdenados->count();

        for ($i = 0; $i < $totalGrados; $i++) {
            $idActual = $gradosOrdenados[$i]->id_grado;
            $siguienteGrado[$idActual] = ($i + 1 < $totalGrados)
                ? $gradosOrdenados[$i + 1]->id_grado
                : null;
        }

        // 2. Obtener todos los cursos ordenados jerárquicamente DESC (de arriba hacia abajo)
        $cursos = Curso::select('cursos.id_curso', 'cursos.id_grado', 'cursos.id_paralelo', 'cursos.curso')
            ->join('grados', 'cursos.id_grado', '=', 'grados.id_grado')
            ->join('niveles', 'grados.id_nivel', '=', 'niveles.id_nivel')
            ->orderBy('niveles.posicion_ordinal', 'DESC')
            ->orderBy('grados.posicion_ordinal', 'DESC')
            ->orderBy('cursos.id_paralelo', 'ASC')
            ->get();

        // Índice rápido para buscar el curso destino por "id_grado-id_paralelo"
        $indiceCursos = $cursos->keyBy(fn($c) => "{$c->id_grado}-{$c->id_paralelo}");

        $transiciones = [];
        $cursosFaltantes = [];

        foreach ($cursos as $curso) {
            $idGradoDestino = $siguienteGrado[$curso->id_grado] ?? null;

            if (is_null($idGradoDestino)) {
                // Último grado del colegio -> egresan (se archivan)
                $transiciones[] = [
                    'id_curso_origen'  => $curso->id_curso,
                    'curso_origen'     => $curso->curso,
                    'id_curso_destino' => null,
                    'curso_destino'    => 'EGRESADO (ARCHIVADO)',
                    'es_egreso'        => true,
                ];
                continue;
            }

            $claveDestino = "{$idGradoDestino}-{$curso->id_paralelo}";
            $cursoDestino = $indiceCursos->get($claveDestino);

            if (!$cursoDestino) {
                $cursosFaltantes[] = $curso->curso;
                continue;
            }

            $transiciones[] = [
                'id_curso_origen'  => $curso->id_curso,
                'curso_origen'     => $curso->curso,
                'id_curso_destino' => $cursoDestino->id_curso,
                'curso_destino'    => $cursoDestino->curso,
                'es_egreso'        => false,
            ];
        }

        return [
            'transiciones'     => $transiciones,
            'cursos_faltantes' => $cursosFaltantes,
        ];
    }

    /**
     * Promueve a TODOS los estudiantes (activos y archivados) y bloquea la gestión.
     */
    public function promover_estudiantes_gestion(int $id_gestion, int $id_usuario, string $ip, string $dispositivo): array
    {
        return DB::transaction(function () use ($id_gestion, $id_usuario, $ip, $dispositivo) {
            // 1. Bloquear la fila de la gestión contra ejecuciones simultáneas
            $gestion = Gestion::where('id_gestion', $id_gestion)->lockForUpdate()->firstOrFail();

            if (!is_null($gestion->promocion_realizada_en)) {
                throw new \RuntimeException(
                    "La promoción de la gestión {$gestion->anio} ya fue ejecutada el {$gestion->promocion_realizada_en}."
                );
            }

            // 2. Validar mapa de transiciones (orden DESC: de arriba hacia abajo)
            $mapa = $this->obtener_mapa_promocion();

            if (!empty($mapa['cursos_faltantes'])) {
                $lista = implode(', ', $mapa['cursos_faltantes']);
                throw new \RuntimeException(
                    "No se puede ejecutar la promoción porque faltan cursos destino con el mismo paralelo para: {$lista}."
                );
            }

            $totalPromovidos = 0;
            $totalEgresados = 0;
            $ahora = now();
            $lineasLog = [];

            // Encabezado del archivo de log
            $lineasLog[] = "==========================================================================";
            $lineasLog[] = "LOG DE PROMOCIÓN ANUAL DE ESTUDIANTES - GESTIÓN {$gestion->anio}";
            $lineasLog[] = "Fecha de ejecución : " . $ahora->format('d/m/Y H:i:s');
            $lineasLog[] = "Ejecutado por      : " . (auth()->user()->correo ?? "Usuario ID {$id_usuario}");
            $lineasLog[] = "==========================================================================";
            $lineasLog[] = "";

            // 3. Recorrer transiciones en orden DESC (evita efecto cascada)
            foreach ($mapa['transiciones'] as $item) {
                // Para el LOG solo nos interesan los estudiantes ACTIVOS (estado = 1),
                // tanto en grados intermedios como en el último grado (egreso).
                $estudiantesActivosCurso = self::select('estudiantes.id_estudiante', 'estudiantes.id_persona', 'estudiantes.estado')
                    ->join('personas', 'estudiantes.id_persona', '=', 'personas.id_persona')
                    ->with('persona:id_persona,apellido_paterno,apellido_materno,nombres')
                    ->where('estudiantes.id_curso', $item['id_curso_origen'])
                    ->where('estudiantes.estado', 1)
                    ->orderBy('personas.apellido_paterno', 'ASC')
                    ->orderBy('personas.apellido_materno', 'ASC')
                    ->orderBy('personas.nombres', 'ASC')
                    ->get();

                // Registrar únicamente a los activos en el log antes del UPDATE
                foreach ($estudiantesActivosCurso as $est) {
                    $nombreRaw = $est->persona?->apellidos_nombres ?? "ESTUDIANTE ID {$est->id_estudiante}";
                    $nombre = Str::squish($nombreRaw); // Convierte espacios múltiples en uno solo y elimina espacios al inicio y final

                    if ($item['es_egreso']) {
                        $lineasLog[] = "{$nombre} — Egresado y archivado desde {$item['curso_origen']}";
                    } else {
                        $lineasLog[] = "{$nombre} — Promovido de {$item['curso_origen']} a {$item['curso_destino']}";
                    }
                }

                // Ejecutar actualización masiva del curso
                if ($item['es_egreso']) {
                    // En el último grado: solo se archiva a los activos
                    $afectados = self::where('id_curso', $item['id_curso_origen'])
                        ->where('estado', 1)
                        ->update([
                            'estado'              => 0,
                            'modificado_por'      => $id_usuario,
                            'ip'                  => $ip,
                            'dispositivo'         => $dispositivo,
                            'fecha_actualizacion' => $ahora,
                        ]);
                    $totalEgresados += $afectados;
                } else {
                    // En grados intermedios: se actualiza el curso a TODOS (activos y archivados),
                    // pero en el resumen numérico solo sumamos los activos que figuraron en el log.
                    self::where('id_curso', $item['id_curso_origen'])
                        ->update([
                            'id_curso'            => $item['id_curso_destino'],
                            'modificado_por'      => $id_usuario,
                            'ip'                  => $ip,
                            'dispositivo'         => $dispositivo,
                            'fecha_actualizacion' => $ahora,
                        ]);
                    $totalPromovidos += $estudiantesActivosCurso->count();
                }
            }

            // Resumen al pie del log
            $lineasLog[] = "";
            $lineasLog[] = "==========================================================================";
            $lineasLog[] = "RESUMEN: {$totalPromovidos} promovidos | {$totalEgresados} egresados (archivados)";
            $lineasLog[] = "==========================================================================";

            // 4. Guardar archivo .txt en storage/app/promociones/
            $nombreArchivo = "promociones/promocion_gestion_{$gestion->anio}_" . $ahora->format('Ymd_His') . ".txt";
            Storage::disk('local')->put($nombreArchivo, implode(PHP_EOL, $lineasLog));

            // 5. Bloquear la gestión y guardar la ruta del log
            $gestion->promocion_realizada_en  = $ahora;
            $gestion->promocion_realizada_por = $id_usuario;
            $gestion->promocion_log_path      = $nombreArchivo;
            $gestion->save();

            return [
                'gestion'    => $gestion->anio,
                'promovidos' => $totalPromovidos,
                'egresados'  => $totalEgresados,
                'fecha'      => $ahora->format('d/m/Y H:i:s'),
                'log_path'   => $nombreArchivo,
            ];
        });
    }
}
