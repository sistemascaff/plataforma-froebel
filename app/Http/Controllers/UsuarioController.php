<?php

namespace App\Http\Controllers;

use App\Models\Persona;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

class UsuarioController extends Controller
{
    public function view_main_index()
    {
        return view('index', [
            'head_title' => 'Index'
        ]);
    }

    public function view_iniciar_sesion()
    {
        // Si el usuario ya está autenticado, redirigirlo al dashboard
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('usuarios.login');
    }

    public function view_dashboard(Request $request)
    {
        $tipo_perfil = Auth::user()->persona?->tipo_perfil;

        $usuario = Auth::user();
        $usuario->timestamps = false;
        $usuario->ultima_conexion = Carbon::now();
        $usuario->ultimo_dispositivo = $request->userAgent();
        $usuario->ultima_ip = $request->ip();
        $usuario->save();

        if ($tipo_perfil === 'ADMINISTRADOR' || $tipo_perfil === 'GERENTE GENERAL') {
            return view('panel.admin_super.dashboard', [
                'head_title' => "PANEL DE {$tipo_perfil}",
            ]);
        } else if ($tipo_perfil === 'DIRECTOR') {
            return view('panel.director.dashboard', [
                'head_title' => "PANEL DE {$tipo_perfil}",
            ]);
        } else if ($tipo_perfil === 'SECRETARIA ACADEMICA') {
            return view('panel.secretaria_academica.dashboard', [
                'head_title' => "PANEL DE {$tipo_perfil}",
            ]);
        } else if ($tipo_perfil === 'BIBLIOTECARIA') {
            return view('panel.biblioteca.dashboard', [
                'head_title' => "PANEL DE {$tipo_perfil}",
            ]);
        } else if ($tipo_perfil === 'DIRECTOR DE NIVEL') {
            return view('panel.subdirector.dashboard', [
                'head_title' => "PANEL DE {$tipo_perfil}",
            ]);
        } else if ($tipo_perfil === 'COORDINADOR') {
            return view('panel.coordinador.dashboard', [
                'head_title' => "PANEL DE {$tipo_perfil}",
            ]);
        } else if ($tipo_perfil === 'DOCENTE') {
            return view('panel.docente.dashboard', [
                'head_title' => "PANEL DE {$tipo_perfil}",
            ]);
        } else if ($tipo_perfil === 'REGENTE') {
            return view('panel.regente.dashboard', [
                'head_title' => "PANEL DE {$tipo_perfil}",
            ]);
        } else {
            return redirect()->route('main.index');
        }
    }

    public function view_index()
    {
        return view('usuarios.index', [
            'head_title' => 'GESTIÓN DE USUARIOS',
        ]);
    }

    public function listar()
    {
        // Se omite los usuarios cuyas personas tengan el tipo_perfil "DOCENTE" y "ESTUDIANTE"
        $usuarios = (new Usuario())->get_all_usuarios();

        return response()->json([
            'data' => $usuarios
        ]);
    }

    public function delete(Request $request)
    {
        $request->validate([
            'id_usuario' => ['required', 'numeric', 'integer', 'exists:usuarios,id_usuario'],
        ]);

        $usuario = (new Usuario())->get_usuario($request->id_usuario);

        $tipo_perfil = $usuario->persona?->tipo_perfil;

        $nombreCompleto = $usuario->persona?->nombres_apellidos;

        // Se valida que el usuario no sea de tipo ADMINISTRADOR antes de permitir archivar o desarchivar
        if ($tipo_perfil === 'ADMINISTRADOR') {
            return response()->json([
                'success' => false,
                'message' => "No se puede archivar o desarchivar al usuario <b class=\"text-primary\">{$nombreCompleto}</b> porque es <b class=\"text-info\">ADMINISTRADOR</b>.",
            ], 403);
        }

        DB::beginTransaction();
        try {
            $nuevoEstado = $usuario->estado == '1' ? '0' : '1';
            // Retorna true si el nuevo estado es '0' (archivado), de lo contrario retorna false
            $seArchiva   = $nuevoEstado === '0';

            $usuario->estado = $nuevoEstado;
            $usuario->tiene_acceso = $nuevoEstado; // si "tiene_acceso" debe reflejar el estado
            $usuario->fecha_eliminacion = $seArchiva ? Carbon::now() : null;
            $usuario->eliminado_por = $seArchiva ? auth()->id() : null;
            $usuario->ip = $request->ip();
            $usuario->dispositivo = $request->userAgent();
            $usuario->save();

            $persona = (new Persona())->get_persona($usuario->id_persona);
            $persona->estado = $nuevoEstado;
            $persona->fecha_eliminacion = $seArchiva ? Carbon::now() : null;
            $persona->eliminado_por = $seArchiva ? auth()->id() : null;
            $persona->ip = $request->ip();
            $persona->dispositivo = $request->userAgent();
            $persona->save();

            if ($tipo_perfil === 'DOCENTE' && $persona->docente) {
                $docente = $persona->docente;
                $docente->estado = $nuevoEstado;
                $docente->fecha_eliminacion = $seArchiva ? Carbon::now() : null;
                $docente->eliminado_por = $seArchiva ? auth()->id() : null;
                $docente->ip = $request->ip();
                $docente->dispositivo = $request->userAgent();
                $docente->save();
            } elseif ($tipo_perfil === 'ESTUDIANTE' && $persona->estudiante) {
                $estudiante = $persona->estudiante;
                $estudiante->estado = $nuevoEstado;
                $estudiante->fecha_eliminacion = $seArchiva ? Carbon::now() : null;
                $estudiante->eliminado_por = $seArchiva ? auth()->id() : null;
                $estudiante->ip = $request->ip();
                $estudiante->dispositivo = $request->userAgent();
                $estudiante->save();
            }

            DB::commit();

            // Limpiar la caché del usuario independientemente de si se archivó o desarchivó, ya que su estado ha cambiado y queremos asegurarnos de que la próxima vez que se verifique el acceso, se obtenga la información más reciente.
            Cache::forget('acceso_usuario_' . $usuario->id_usuario);

            return response()->json([
                'success' => true,
                'message' => $usuario->estado == '1'
                    ? "El usuario <b>{$nombreCompleto}</b> con el tipo de perfil <b>{$tipo_perfil}</b> fue restaurado con éxito."
                    : "El usuario <b>{$nombreCompleto}</b> con el tipo de perfil <b>{$tipo_perfil}</b> fue archivado con éxito.",
                'usuario' => $usuario,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => "Error al eliminar el usuario: <b>{$e->getMessage()}</b>",
            ], 500);
        }
    }

    public function verificar(Request $request)
    {
        $request->validate([
            'correo' => ['required', 'email'],
            'contrasenha' => ['required', 'string'],
        ]);

        $usuario = (new Usuario())->login(
            trim(strtoupper($request->correo))
        );

        if (!$usuario) {
            return redirect()->route('login')->with([
                'mensaje' => "El usuario con el correo {$request->correo} no existe.",
                'login_correo' => $request->correo,
                'login_contrasenha' => $request->contrasenha,
                'login_remember' => $request->boolean('remember'),
            ]);
        }
        if ($usuario->tiene_acceso == '0') {
            return redirect()->route('login')->with([
                'mensaje' => "El usuario con el correo {$request->correo} no tiene acceso al sistema.",
                'login_correo' => $request->correo,
                'login_contrasenha' => $request->contrasenha,
                'login_remember' => $request->boolean('remember'),
            ]);
        }
        if ($request->contrasenha != helper_decrypt($usuario->contrasenha)) {
            return redirect()->route('login')->with([
                'mensaje' => 'Contraseña incorrecta.',
                'login_correo' => $request->correo,
                'login_contrasenha' => $request->contrasenha,
                'login_remember' => $request->boolean('remember'),
            ]);
        }

        // Le pasamos el objeto del usuario y un booleano (true si marcó el checkbox de "Recuérdame")
        $recordar = $request->boolean('remember');
        Auth::login($usuario, $recordar);
        // ----------------------------

        //Actualizar datos de la última conexión
        $usuario->timestamps = false;
        $usuario->ultima_conexion = Carbon::now();
        $usuario->ultimo_dispositivo = $request->userAgent();
        $usuario->ultima_ip = $request->ip();
        $usuario->save();

        return redirect()->route('dashboard');
    }

    public function cerrar_sesion()
    {
        Auth::logout(); // Mata la sesión nativa y la cookie de "recuérdame"
        session()->flush(); // Mata la sesión manual

        return redirect()->route('login');
    }

    public function cambiar_contrasenha(Request $request)
    {
        $request->validate([
            'contrasenha_actual' => ['required', 'string'],
            'nueva_contrasenha' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $usuario = Auth::user();

        if ($request->contrasenha_actual != helper_decrypt($usuario->contrasenha)) {
            return response()->json([
                'success' => false,
                'message' => "La contraseña actual es incorrecta.",
            ], 400);
        }

        $usuario->contrasenha = helper_encrypt($request->nueva_contrasenha);
        $usuario->save();

        return response()->json([
            'success' => true,
            'message' => "La contraseña ha sido cambiada con éxito.",
        ]);
    }
}
