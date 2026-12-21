<?php

namespace App\Http\Controllers;

use App\Http\Requests\PersonaValidation;
use App\Models\Docente;
use App\Models\Persona;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PersonaController extends Controller
{
    public function view_index()
    {
        $omitirPerfiles = ['DIRECTOR DE NIVEL', 'COORDINADOR', 'DOCENTE', 'ESTUDIANTE'];

        $tipos_perfil = Persona::whereNotIn('tipo_perfil', $omitirPerfiles)
            ->distinct()
            ->orderBy('tipo_perfil')
            ->pluck('tipo_perfil');

        return view('personas.index', [
            'head_title' => 'GESTIÓN DE PERSONAL',
            'tipos_perfil' => $tipos_perfil
        ]);
    }

    public function view_details($id_persona)
    {
        $persona = (new Persona())->get_persona($id_persona);

        return view('personas.details', [
            'head_title' => "{$persona->tipo_perfil}: {$persona->nombres_apellidos}",
            'persona'    => $persona,
        ]);
    }

    public function view_perfil()
    {
        $tipo_perfil = Auth::user()->persona?->tipo_perfil;

        if (in_array($tipo_perfil, ['ADMINISTRADOR', 'GERENTE GENERAL', 'DIRECTOR', 'SECRETARIA ACADEMICA', 'BIBLIOTECARIA', 'REGENTE'])) {
            $persona = (new Persona())->get_persona(auth()->user()->id_persona);
            return view('personas.details', [
                'head_title' => "Mi perfil",
                'persona'    => $persona,
            ]);
        }

        if (in_array($tipo_perfil, ['DIRECTOR DE NIVEL', 'COORDINADOR', 'DOCENTE'])) {
            $docente = (new Docente())->get_docente(auth()->user()->persona->docente?->id_docente);
            return view('docentes.details', [
                'head_title' => "Mi perfil",
                'docente'    => $docente,
            ]);
        }
    }

    public function listar(Request $request)
    {
        $tipo_perfil = Auth::user()->persona?->tipo_perfil;
        $filtros = [];
        $personas = null;

        if ($request->tipo_perfil !== null) {
            $filtros['tipo_perfil'] = $request->tipo_perfil;
        }
        if ($request->estado !== null && $request->estado !== '') {
            $filtros['estado'] = $request->estado;
        }

        // La función get_personal() se salta la convención de nombres debido a que exceptúa los tipos de perfil que ya tienen sus módulos dedicados ([DIRECTOR DE NIVEL, COORDINADOR, DOCENTE] = Módulo de gestión de docentes) y ESTUDIANTE, por ende solo recupera a las demás personas que también son parte del personal administrativo y académico de la institución.

        if ($filtros && count($filtros) > 0) {
            $personas = (new Persona())->get_personal($filtros);
        } else {
            $personas = (new Persona())->get_personal();
        }

        // Solo si el usuario es un administrador, iterar sobre la colección para descifrar la contraseña
        if ($tipo_perfil === 'ADMINISTRADOR') {
            $personas->map(function ($persona) {
                // Verificamos que las relaciones existan para evitar errores de "null pointer"
                if ($persona->usuario && $persona->usuario->contrasenha) {
                    // Reemplazamos el valor de la columna 'contrasenha' por su versión descifrada
                    $contrasenhaCifrada = $persona->usuario->contrasenha;
                    $persona->usuario->contrasenha_descifrada = helper_decrypt($contrasenhaCifrada);
                }
                return $persona;
            });
        }

        return response()->json([
            'data' => $personas
        ]);
    }

    public function listar_biblioteca()
    {
        $personas = (new Persona())->get_all_personas_biblioteca();
        return response()->json([
            'data' => $personas
        ]);
    }

    public function listar_cumpleanhos(Request $request)
    {
        $request->validate([
            'rango_fechas' => 'nullable|in:hoy,esta_semana,este_mes,personalizado',
            'fecha_inicio' => 'nullable|required_if:rango_fechas,personalizado|date',
            'fecha_fin'    => 'nullable|required_if:rango_fechas,personalizado|date|after_or_equal:fecha_inicio',
        ], [
            'fecha_fin.after_or_equal' => 'La fecha final debe ser mayor o igual a la fecha inicial.',
        ]);

        $filtros = [];
        $now = now();

        if ($request->filled('tipo_perfil')) {
            $filtros['tipo_perfil'] = $request->tipo_perfil;
        }

        if ($request->boolean('solo_personal')) {
            $filtros['excluir_perfiles'] = ['ESTUDIANTE'];
        }

        $rango_fechas = $request->input('rango_fechas', null);

        if (!empty($rango_fechas)) {
            switch ($rango_fechas) {
                case 'hoy':
                    $filtros['dia'] = $now->day;
                    $filtros['mes'] = $now->month;
                    break;

                case 'esta_semana':
                    $inicioSemana = $now->copy()->startOfWeek();
                    $finSemana    = $now->copy()->endOfWeek();

                    $filtros['md_inicio'] = $inicioSemana->format('m-d');
                    $filtros['md_fin']    = $finSemana->format('m-d');
                    break;

                case 'este_mes':
                    $filtros['solo_mes'] = $now->month;
                    break;

                case 'personalizado':
                    if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
                        $inicio = Carbon::parse($request->fecha_inicio)->startOfDay();
                        $fin    = Carbon::parse($request->fecha_fin)->startOfDay();

                        // Si el rango abarca 365 días o más, equivale a "Todos"
                        if ($inicio->diffInDays($fin) < 365) {
                            $filtros['md_inicio'] = $inicio->format('m-d');
                            $filtros['md_fin']    = $fin->format('m-d');
                        }
                    }
                    break;
            }
        }

        $personas = (new Persona())->get_all_personas_cumpleanhos($filtros);

        return response()->json([
            'success'      => true,
            'rango_fechas' => $rango_fechas ?? 'todos',
            'data'         => $personas
        ]);
    }

    public function mostrar(Request $request)
    {
        $persona = (new Persona())->get_persona($request->persona);
        return response()->json([
            'data' => $persona
        ]);
    }

    public function create(PersonaValidation $request)
    {
        if ($request->tipo_perfil === 'ADMINISTRADOR' && auth()->id() !== 1 && auth()->user()->persona->tipo_perfil !== 'ADMINISTRADOR') {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado: Solo el primer administrador puede crear otro administrador',
            ], 403);
        }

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
            $persona->celular = $request->celular;
            $persona->telefono = $request->telefono ?? '0';

            // Tipos de perfil existentes actualmente: ADMINISTRADOR, GERENTE GENERAL, DIRECTOR, SECRETARIA ACADEMICA, BIBLIOTECARIA.
            $persona->tipo_perfil = $request->tipo_perfil;
            $persona->creado_por = auth()->id();
            $persona->ip = $request->ip();
            $persona->dispositivo = $request->userAgent();
            $persona->save();

            // 2. Crear el usuario vinculado a la persona (solo si requiere acceso al sistema)
            if ($request->tipo_perfil !== 'PERSONAL DE SERVICIOS') {
                $usuario = new Usuario();
                $usuario->id_persona = $persona->id_persona;
                $usuario->correo = $request->correo;
                $usuario->contrasenha = helper_encrypt($request->contrasenha);

                // Si se sube una foto de perfil, se guarda el nombre del archivo en el campo correspondiente
                if ($request->hasFile('foto_perfil')) {
                    $foto = $request->file('foto_perfil');
                    $nombreArchivo = 'persona_' . $persona->id_persona . '_' . Str::random(32) . '.webp';
                    $rutaDestino = 'public/fotos_perfil/personas/' . $nombreArchivo;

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

                        $usuario->url_foto_perfil = 'public/storage/fotos_perfil/personas/' . $nombreArchivo;
                    }
                } else {
                    $usuario->url_foto_perfil = 'public/img/user.png';
                }

                $usuario->creado_por = auth()->id();
                $usuario->ip = $request->ip();
                $usuario->dispositivo = $request->userAgent();
                $usuario->save();
            }
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Personal registrado correctamente',
                'persona' => $persona,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar el personal: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function update(PersonaValidation $request, $id_persona)
    {
        DB::beginTransaction();
        try {
            // 1. Actualizar la persona vinculada
            $persona = (new Persona())->get_persona($id_persona);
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
            $persona->telefono                 = $request->telefono ?? '0';
            //$persona->tipo_perfil              = $request->tipo_perfil;
            $persona->modificado_por           = auth()->id();
            $persona->ip                       = $request->ip();
            $persona->dispositivo              = $request->userAgent();
            $persona->save();

            // 2. Actualizar el usuario vinculado
            if ($persona->tipo_perfil !== 'PERSONAL DE SERVICIOS') {
                $usuario = (new Usuario())->get_usuario_desde_persona($persona->id_persona);

                if ($usuario) {
                    $usuario->correo = $request->correo ?? $usuario->correo;

                    if ($request->filled('contrasenha')) {
                        $usuario->contrasenha = helper_encrypt($request->contrasenha);
                    }

                    // Si se sube una nueva foto de perfil, se guarda el nombre del archivo en el campo correspondiente
                    if ($request->hasFile('foto_perfil')) {
                        // Eliminar la foto anterior del disco si existe y no es la predeterminada
                        if ($usuario->url_foto_perfil && $usuario->url_foto_perfil !== 'public/img/user.png') {
                            $archivoViejo = str_replace('public/storage/', 'public/', $usuario->url_foto_perfil);
                            Storage::delete($archivoViejo);
                        }

                        $foto = $request->file('foto_perfil');
                        $nombreArchivo = 'persona_' . $persona->id_persona . '_' . Str::random(32) . '.webp';
                        $rutaDestino = 'public/fotos_perfil/personas/' . $nombreArchivo;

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

                            $usuario->url_foto_perfil = 'public/storage/fotos_perfil/personas/' . $nombreArchivo;
                        }
                    }

                    $usuario->modificado_por = auth()->id();
                    $usuario->ip = $request->ip();
                    $usuario->dispositivo = $request->userAgent();
                    $usuario->save();
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Personal actualizado correctamente',
                'persona' => $persona,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el personal: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function delete(Request $request)
    {
        $request->validate([
            'id_persona' => ['required', 'numeric', 'integer', 'exists:personas,id_persona'],
        ]);

        DB::beginTransaction();
        try {
            $persona = (new Persona())->get_persona($request->id_persona);

            $nuevoEstado = $persona->estado == '1' ? '0' : '1';
            $seArchiva   = $nuevoEstado === '0';

            $persona->estado = $nuevoEstado;
            $persona->fecha_eliminacion = $seArchiva ? Carbon::now() : null;
            $persona->eliminado_por = $seArchiva ? auth()->id() : null;
            $persona->ip = $request->ip();
            $persona->dispositivo = $request->userAgent();
            $persona->save();

            $usuario = (new Usuario())->get_usuario_desde_persona($persona->id_persona);

            if ($usuario) {
                $usuario->estado = $nuevoEstado;
                $usuario->tiene_acceso = $seArchiva ? '0' : '1';
                $usuario->fecha_eliminacion = $seArchiva ? Carbon::now() : null;
                $usuario->eliminado_por = $seArchiva ? auth()->id() : null;
                $usuario->ip = $request->ip();
                $usuario->dispositivo = $request->userAgent();
                $usuario->save();
            }

            // Limpiar la caché del usuario independientemente de si se archivó o desarchivó, ya que su estado ha cambiado y queremos asegurarnos de que la próxima vez que se verifique el acceso, se obtenga la información más reciente.
            if ($usuario) {
                Cache::forget('acceso_usuario_' . $usuario->id_usuario);
            }

            return response()->json([
                'success' => true,
                'message' => $seArchiva
                    ? 'Personal archivado con éxito.'
                    : 'Personal restaurado con éxito.',
                'persona' => $persona,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar al personal: ' . $e->getMessage(),
            ], 500);
        }
    }
}
