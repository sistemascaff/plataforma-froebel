<?php

namespace App\Http\Controllers;

use App\Http\Requests\GestionValidation;
use App\Models\Estudiante;
use App\Models\Gestion;
use App\Models\Periodo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class GestionController extends Controller
{
    public function view_index()
    {
        return view('gestiones.index', [
            'head_title' => 'ADMINISTRACIÓN DE GESTIONES',
        ]);
    }

    public function view_details($gestion)
    {
        $gestion = (new Gestion())->get_gestion($gestion);

        return view('gestiones.details', [
            'head_title' => 'GESTIÓN: ' . $gestion->anio,
            'gestion' => $gestion,
        ]);
    }

    public function listar()
    {
        $gestiones = (new Gestion())->get_all_gestiones();
        return response()->json([
            'data' => $gestiones
        ]);
    }

    public function mostrar(Request $request)
    {
        $gestion = (new Gestion())->get_gestion($request->gestion);
        return response()->json([
            'data' => $gestion
        ]);
    }

    public function create(GestionValidation $request)
    {
        $gestion = new Gestion();
        $gestion->anio = $request->anio;
        $gestion->limite_periodos = $request->limite_periodos;
        $gestion->limite_dimensiones = $request->limite_dimensiones;
        $gestion->creado_por = auth()->id();
        $gestion->ip = $request->ip();
        $gestion->dispositivo = $request->userAgent();
        $gestion->save();

        return response()->json([
            'success' => true,
            'message' => 'Gestión creada correctamente',
            'gestion' => $gestion
        ]);
    }

    public function update(GestionValidation $request, $id_gestion)
    {
        $gestion = (new Gestion())->get_gestion($id_gestion);
        $gestion->anio = $request->anio;
        $gestion->limite_periodos = $request->limite_periodos;
        $gestion->limite_dimensiones = $request->limite_dimensiones;
        $gestion->modificado_por = auth()->id();
        $gestion->ip = $request->ip();
        $gestion->dispositivo = $request->userAgent();
        $gestion->save();

        return response()->json([
            'success' => true,
            'message' => 'Gestión actualizada correctamente',
            'gestion' => $gestion
        ]);
    }

    public function delete(Request $request)
    {
        $request->validate([
            'id_gestion' => ['required', 'numeric', 'integer', 'exists:gestiones,id_gestion'],
        ]);

        $gestion = (new Gestion())->get_gestion($request->id_gestion);

        $nuevoEstado = $gestion->estado == '1' ? '0' : '1';

        $gestion->estado = $nuevoEstado;
        $gestion->fecha_eliminacion = $nuevoEstado == '0' ? Carbon::now() : null;
        $gestion->eliminado_por = $nuevoEstado == '0' ? auth()->id() : null;
        $gestion->ip = $request->ip();
        $gestion->dispositivo = $request->userAgent();
        $gestion->save();

        return response()->json([
            'success' => true,
            'message' => $nuevoEstado == '1' ? 'La gestión fue restaurada con éxito.' : 'La gestión fue archivada con éxito.',
            'gestion' => $gestion
        ]);
    }

    public function promover_estudiantes(Request $request, int $id_gestion)
    {
        // 1. Solo ADMINISTRADOR
        if (Auth::user()->persona?->tipo_perfil !== 'ADMINISTRADOR') {
            return response()->json([
                'success' => false,
                'message' => 'Solo el ADMINISTRADOR tiene permisos para ejecutar la promoción anual.'
            ], 403);
        }

        // 2. Validar ingreso de contraseña
        $request->validate([
            'contrasenha' => 'required|string',
        ], [
            'contrasenha.required' => 'Debe ingresar su contraseña para confirmar esta operación.'
        ]);

        // 3. Verificar contraseña contra el usuario autenticado
        // Ajusta esta línea con tu helper/método de descifrado o cifrado de UsuarioController
        $usuario = Auth::user();
        $contrasenhaValida = ($request->contrasenha === helper_decrypt($usuario->contrasenha));
        // Si usas Hash::check, sería: Hash::check($request->contrasenha, $usuario->contrasenha)

        if (!$contrasenhaValida) {
            return response()->json([
                'success' => false,
                'message' => 'La contraseña ingresada es incorrecta.'
            ], 422);
        }

        // 4. Obtener la gestión y verificar bloqueo
        $gestion = Gestion::findOrFail($id_gestion);

        if (!is_null($gestion->promocion_realizada_en)) {
            return response()->json([
                'success' => false,
                'message' => "La promoción de la gestión {$gestion->anio} ya fue realizada el {$gestion->promocion_realizada_en}."
            ], 422);
        }

        // 5. Validar que no existan periodos activos en esta gestión
        $hayPeriodosActivos = Periodo::where('id_gestion', $gestion->id_gestion)
            ->where('estado', 1)
            ->exists();

        if ($hayPeriodosActivos) {
            return response()->json([
                'success' => false,
                'message' => "Debes cerrar todos los periodos académicos de la gestión {$gestion->anio} antes de promover a los estudiantes."
            ], 422);
        }

        try {
            $resultado = (new Estudiante())->promover_estudiantes_gestion(
                $gestion->id_gestion,
                auth()->id(),
                $request->ip(),
                $request->userAgent()
            );

            $gestion->estado = 0; // Archivar la gestión después de la promoción
            $gestion->fecha_eliminacion = Carbon::now();
            $gestion->eliminado_por = auth()->id();
            $gestion->ip = $request->ip();
            $gestion->dispositivo = $request->userAgent();
            $gestion->save();

            return response()->json([
                'success'      => true,
                'message'      => "Promoción de la gestión {$resultado['gestion']} completada, la gestión ha sido archivada.
                    <br>
                    Promovidos: {$resultado['promovidos']} | Egresados (archivados): {$resultado['egresados']}.",
                'data'         => $resultado,
                'download_url' => route('gestiones.promocion.log', $gestion->id_gestion),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error crítico durante la promoción: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function descargar_log_promocion(int $id_gestion)
    {
        if (Auth::user()->persona?->tipo_perfil !== 'ADMINISTRADOR') {
            abort(403, 'No tienes permisos para descargar este registro.');
        }

        $gestion = Gestion::findOrFail($id_gestion);

        if (empty($gestion->promocion_log_path) || !Storage::disk('local')->exists($gestion->promocion_log_path)) {
            abort(404, 'No se encontró el archivo de log para esta gestión.');
        }

        // Descargar el archivo de log como texto plano (este cambio lo hice porque el método download de Storage me estaba marcando error en el IDE (PHP Intelephense) y no me permitía compilar el proyecto, aunque en ejecución funcionaba bien. Por eso opté por usar response() directamente.)
        return response(
            Storage::disk('local')->get($gestion->promocion_log_path),
            200,
            [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="log_promocion_gestion_' . $gestion->anio . '.txt"',
            ]
        );
        /*
        return Storage::disk('local')->download(
            $gestion->promocion_log_path,
            "log_promocion_gestion_{$gestion->anio}.txt",
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );*/
    }
}
