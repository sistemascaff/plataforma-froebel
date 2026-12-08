<?php

namespace App\Http\Controllers;

use App\Http\Requests\EstudianteValidation;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Nivel;
use App\Models\Persona;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


class EstudianteController extends Controller
{
    public function view_index()
    {
        $this->authorize('viewAny', Estudiante::class);

        $tipo_perfil = Auth::user()->persona?->tipo_perfil;

        if ($tipo_perfil === 'DIRECTOR DE NIVEL') {
            $filtros['nivel'] = Auth::user()->persona?->docente?->id_nivel;
            $cursos = (new Curso())->get_cursos($filtros);
            $grados = (new Grado())->get_grados($filtros);
        } else {
            $cursos = (new Curso())->get_all_cursos();
            $grados = (new Grado())->get_all_grados();
        }

        $niveles = (new Nivel())->get_all_niveles();

        return view('estudiantes.index', [
            'head_title' => 'GESTIÓN DE ESTUDIANTES',
            'cursos' => $cursos,
            'niveles' => $niveles,
            'grados' => $grados
        ]);
    }

    public function view_details(int $id_estudiante)
    {
        $estudiante = (new Estudiante())->get_estudiante($id_estudiante);

        $this->authorize('view', $estudiante);

        return view('estudiantes.details', [
            'head_title' => "ESTUDIANTE: {$estudiante->persona->apellidos_nombres}",
            'estudiante'    => $estudiante,
        ]);
    }

    public function listar(Request $request)
    {
        $this->authorize('viewAny', Estudiante::class);

        $tipo_perfil = Auth::user()->persona?->tipo_perfil;
        $filtros = [];
        $estudiantes = null;

        // Filtros dinámicos (Desde la vista)
        if ($request->filled('id_nivel')) {
            $filtros['nivel'] = $request->id_nivel;
        }
        if ($request->filled('id_grado')) {
            $filtros['grado'] = $request->id_grado;
        }
        if ($request->filled('id_curso')) {
            $filtros['curso'] = $request->id_curso;
        }
        if ($request->filled('id_paralelo')) {
            $filtros['paralelo'] = $request->id_paralelo;
        }
        if ($request->estado !== null && $request->estado !== '') {
            $filtros['estado'] = $request->estado;
        }

        if ($tipo_perfil === 'DIRECTOR DE NIVEL') {
            $filtros['nivel'] = Auth::user()->persona?->docente?->id_nivel;
            $estudiantes = (new Estudiante())->get_estudiantes($filtros);
        } elseif ($filtros && count($filtros) > 0) {
            $estudiantes = (new Estudiante())->get_estudiantes($filtros);
        } else {
            $estudiantes = (new Estudiante())->get_all_estudiantes();
        }

        // Iterar sobre la colección para descifrar la contraseña
        $estudiantes->map(function ($estudiante) {
            // Verificamos que las relaciones existan para evitar errores de "null pointer"
            if ($estudiante->persona && $estudiante->persona->usuario && $estudiante->persona->usuario->contrasenha) {
                // Reemplazamos el valor de la columna 'contrasenha' por su versión descifrada
                $contrasenhaCifrada = $estudiante->persona->usuario->contrasenha;
                $estudiante->persona->usuario->contrasenha_descifrada = helper_decrypt($contrasenhaCifrada) ?? '';
            }
            return $estudiante;
        });

        return response()->json(['data' => $estudiantes]);
    }

    public function listar_para_asignaturas()
    {
        $estudiantes = (new Estudiante())->get_all_estudiantes_asignaturas();

        return response()->json(['data' => $estudiantes]);
    }

    public function mostrar(Request $request)
    {
        $estudiante = (new Estudiante())->get_estudiante($request->estudiante);

        $this->authorize('view', $estudiante);

        $estudiante->persona->usuario->contrasenha_descifrada = helper_decrypt($estudiante->persona->usuario->contrasenha) ?? '';

        return response()->json(['data' => $estudiante]);
    }

    public function mostrar_asistencias(Request $request)
    {
        $asistencias = (new Estudiante())->get_estudiante_asistencias($request->estudiante);

        return response()->json(['data' => $asistencias]);
    }

    public function create(EstudianteValidation $request)
    {
        $this->authorize('create', Estudiante::class);

        DB::beginTransaction();
        try {
            // 1. Crear la persona
            $persona = new Persona();
            $persona->id_colegio = Auth::user()->persona?->id_colegio; // o el que corresponda
            $persona->apellido_paterno = strtoupper($request->apellido_paterno);
            $persona->apellido_materno = strtoupper($request->apellido_materno);
            $persona->nombres = strtoupper($request->nombres);
            $persona->documento_identificacion = $request->documento_identificacion;
            $persona->documento_complemento = $request->documento_complemento ?? '';
            $persona->documento_expedido = strtoupper($request->documento_expedido);
            $persona->fecha_nacimiento = $request->fecha_nacimiento;
            $persona->sexo = $request->sexo;
            $persona->idioma = $request->idioma ?? 'ESPAÑOL';
            $persona->celular = $request->celular ?? '';
            $persona->telefono = $request->telefono ?? '';
            $persona->tipo_perfil = 'ESTUDIANTE';
            $persona->creado_por = auth()->id();
            $persona->ip = $request->ip();
            $persona->dispositivo = $request->userAgent();
            $persona->save();

            // 2. Crear el estudiante vinculado a la persona
            $estudiante = new Estudiante();
            $estudiante->id_persona = $persona->id_persona;
            $estudiante->id_curso = $request->id_curso;
            $estudiante->nacimiento_pais = $request->nacimiento_pais ?? '';
            $estudiante->nacimiento_departamento = $request->nacimiento_departamento ?? '';
            $estudiante->nacimiento_provincia = $request->nacimiento_provincia ?? '';
            $estudiante->nacimiento_localidad = $request->nacimiento_localidad ?? '';
            $estudiante->salud_tipo_sangre = $request->salud_tipo_sangre ?? '';
            $estudiante->salud_alergias = $request->salud_alergias ?? '';
            $estudiante->salud_datos = $request->salud_datos ?? '';
            $estudiante->creado_por = auth()->id();
            $estudiante->ip = $request->ip();
            $estudiante->dispositivo = $request->userAgent();
            $estudiante->save();

            // 3. Crear el usuario vinculado a la persona
            $correo = trim((string) ($request->correo ?? ''));
            $contrasenha = (string) ($request->contrasenha ?? '');

            $usuario = new Usuario();
            $usuario->id_persona = $persona->id_persona;
            $usuario->correo = $correo;
            $usuario->contrasenha = $contrasenha !== '' ? helper_encrypt($contrasenha) : '';
            $usuario->tiene_acceso = ($correo !== '' && $contrasenha !== '') ? '1' : '0';

            // Si se sube una foto de perfil, se guarda el nombre del archivo en el campo correspondiente
            if ($request->hasFile('foto_perfil')) {
                $foto = $request->file('foto_perfil');
                $nombreArchivo = 'estudiante_' . $persona->id_persona . '_' . Str::random(32) . '.webp';
                $rutaDestino = 'public/fotos_perfil/estudiantes/' . $nombreArchivo;

                // Cargar la imagen en memoria y convertirla
                $contenido = file_get_contents($foto->getRealPath());
                $imagenGd = imagecreatefromstring($contenido);

                if ($imagenGd !== false) {
                    // Preservar transparencia si proviene de un PNG/WebP
                    imagepalettetotruecolor($imagenGd);
                    imagealphablending($imagenGd, true);
                    imagesavealpha($imagenGd, true);

                    // Capturar el stream en formato WebP con calidad 80 (ajustable de 0 a 100)
                    ob_start();
                    imagewebp($imagenGd, null, 80);
                    $webpContenido = ob_get_clean();
                    imagedestroy($imagenGd);

                    // Guardar mediante el Storage de Laravel
                    Storage::put($rutaDestino, $webpContenido);

                    $usuario->url_foto_perfil = 'public/storage/fotos_perfil/estudiantes/' . $nombreArchivo;
                }
            } else {
                $usuario->url_foto_perfil = 'public/img/user.png';
            }

            $usuario->creado_por = auth()->id();
            $usuario->ip = $request->ip();
            $usuario->dispositivo = $request->userAgent();
            $usuario->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Estudiante registrado correctamente',
                'estudiante' => $estudiante,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar el estudiante: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function update(EstudianteValidation $request, int $id_estudiante)
    {
        $estudiante = (new Estudiante())->get_estudiante($id_estudiante);

        $this->authorize('update', $estudiante);

        DB::beginTransaction();
        try {
            // 1. Actualizar la persona vinculada
            $persona = (new Persona())->get_persona($estudiante->id_persona);
            $persona->apellido_paterno         = strtoupper($request->apellido_paterno);
            $persona->apellido_materno         = strtoupper($request->apellido_materno);
            $persona->nombres                  = strtoupper($request->nombres);
            $persona->documento_identificacion = $request->documento_identificacion;
            $persona->documento_complemento    = $request->documento_complemento ?? '';
            $persona->documento_expedido       = strtoupper($request->documento_expedido);
            $persona->fecha_nacimiento         = $request->fecha_nacimiento;
            $persona->sexo                     = $request->sexo;
            $persona->idioma                   = $request->idioma ?? 'ESPAÑOL';
            $persona->celular                  = $request->celular;
            $persona->telefono                 = $request->telefono;
            $persona->tipo_perfil = 'ESTUDIANTE';
            $persona->modificado_por           = auth()->id();
            $persona->ip                       = $request->ip();
            $persona->dispositivo              = $request->userAgent();
            $persona->save();

            // 2. Actualizar el estudiante
            $estudiante->id_curso = $request->id_curso;
            $estudiante->nacimiento_pais = $request->nacimiento_pais;
            $estudiante->nacimiento_departamento = $request->nacimiento_departamento;
            $estudiante->nacimiento_provincia = $request->nacimiento_provincia;
            $estudiante->nacimiento_localidad = $request->nacimiento_localidad;
            $estudiante->salud_tipo_sangre = $request->salud_tipo_sangre;
            $estudiante->salud_alergias = $request->salud_alergias;
            $estudiante->salud_datos = $request->salud_datos;
            $estudiante->modificado_por  = auth()->id();
            $estudiante->ip              = $request->ip();
            $estudiante->dispositivo     = $request->userAgent();
            $estudiante->save();

            // 3. Actualizar el usuario vinculado
            $usuario = (new Usuario())->get_usuario_desde_persona($persona->id_persona);

            if ($request->filled('correo')) {
                $usuario->correo = trim($request->correo);
            } elseif ($request->has('correo') && is_null($request->correo)) {
                $usuario->correo = '';
            }

            // Solo actualizamos la contraseña si el usuario escribió una nueva
            if ($request->filled('contrasenha')) {
                $usuario->contrasenha = helper_encrypt($request->contrasenha);
            }

            // Habilitar acceso automáticamente si el estudiante está activo y ya cuenta con correo y contraseña
            $tieneCredencialesCompletas = trim((string) $usuario->correo) !== '' && trim((string) $usuario->contrasenha) !== '';
            $usuario->tiene_acceso = ($estudiante->estado == '1' && $tieneCredencialesCompletas) ? '1' : '0';

            // Si se sube una nueva foto de perfil
            if ($request->hasFile('foto_perfil')) {
                // Eliminar la foto anterior del disco si existe y no es la predeterminada
                if ($usuario->url_foto_perfil && $usuario->url_foto_perfil !== 'public/img/user.png') {
                    $archivoViejo = str_replace('public/storage/', 'public/', $usuario->url_foto_perfil);
                    Storage::delete($archivoViejo);
                }

                $foto = $request->file('foto_perfil');
                $nombreArchivo = 'estudiante_' . $persona->id_persona . '_' . Str::random(32) . '.webp';
                $rutaDestino = 'public/fotos_perfil/estudiantes/' . $nombreArchivo;

                // Cargar la imagen en memoria y convertirla
                $contenido = file_get_contents($foto->getRealPath());
                $imagenGd = imagecreatefromstring($contenido);

                if ($imagenGd !== false) {
                    // Preservar transparencia si proviene de un PNG/WebP
                    imagepalettetotruecolor($imagenGd);
                    imagealphablending($imagenGd, true);
                    imagesavealpha($imagenGd, true);

                    // Capturar el stream en formato WebP con calidad 80 (ajustable de 0 a 100)
                    ob_start();
                    imagewebp($imagenGd, null, 80);
                    $webpContenido = ob_get_clean();
                    imagedestroy($imagenGd);

                    // Guardar mediante el Storage de Laravel
                    Storage::put($rutaDestino, $webpContenido);

                    $usuario->url_foto_perfil = 'public/storage/fotos_perfil/estudiantes/' . $nombreArchivo;
                }
            }

            $usuario->modificado_por = auth()->id();
            $usuario->ip = $request->ip();
            $usuario->dispositivo = $request->userAgent();
            $usuario->save();

            DB::commit();

            Cache::forget('acceso_usuario_' . $usuario->id_usuario);

            return response()->json([
                'success' => true,
                'message' => 'Estudiante actualizado correctamente',
                'estudiante' => $estudiante,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el estudiante: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function delete(Request $request)
    {
        $request->validate([
            'id_estudiante' => ['required', 'numeric', 'integer', 'exists:estudiantes,id_estudiante'],
        ]);

        $estudiante = (new Estudiante())->get_estudiante($request->id_estudiante);

        $this->authorize('delete', $estudiante);

        DB::beginTransaction();
        try {
            $nuevoEstado = $estudiante->estado == '1' ? '0' : '1';
            $seArchiva   = $nuevoEstado === '0';

            $estudiante->estado = $nuevoEstado;
            $estudiante->fecha_eliminacion = $seArchiva ? Carbon::now() : null;
            $estudiante->eliminado_por = $seArchiva ? auth()->id() : null;
            $estudiante->ip = $request->ip();
            $estudiante->dispositivo = $request->userAgent();
            $estudiante->save();

            $persona = (new Persona())->get_persona($estudiante->id_persona);
            $persona->estado = $nuevoEstado;
            $persona->fecha_eliminacion = $seArchiva ? Carbon::now() : null;
            $persona->eliminado_por = $seArchiva ? auth()->id() : null;
            $persona->ip = $request->ip();
            $persona->dispositivo = $request->userAgent();
            $persona->save();

            $usuario = (new Usuario())->get_usuario_desde_persona($persona->id_persona);
            $usuario->estado = $nuevoEstado;
            // Si el estudiante se archiva, el usuario pierde acceso; si se restaura, recupera acceso
            $usuario->tiene_acceso = $seArchiva ? '0' : '1';
            $usuario->fecha_eliminacion = $seArchiva ? Carbon::now() : null;
            $usuario->eliminado_por = $seArchiva ? auth()->id() : null;
            $usuario->ip = $request->ip();
            $usuario->dispositivo = $request->userAgent();
            $usuario->save();

            DB::commit();

            // Limpiar la caché del usuario independientemente de si se archivó o desarchivó, ya que su estado ha cambiado y queremos asegurarnos de que la próxima vez que se verifique el acceso, se obtenga la información más reciente.
            Cache::forget('acceso_usuario_' . $usuario->id_usuario);

            return response()->json([
                'success' => true,
                'message' => $seArchiva
                    ? 'El estudiante fue archivado con éxito.'
                    : 'El estudiante fue restaurado con éxito.',
                'estudiante' => $estudiante,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el estudiante: ' . $e->getMessage(),
            ], 500);
        }
    }
}
