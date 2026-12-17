<?php

namespace App\Http\Controllers;

use App\Http\Requests\ColegioValidation;
use App\Models\Colegio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ColegioController extends Controller
{
    public function view_index()
    {
        $colegio = (new Colegio())->get_colegio(1);

        $esAdmin = Auth::user()->persona?->tipo_perfil === 'ADMINISTRADOR';

        return view('colegio.index', [
            'head_title' => 'GESTIONAR PARÁMETROS DE COLEGIO',
            'colegio' => $colegio,
            'esAdmin' => $esAdmin
        ]);
    }

    public function update(ColegioValidation $request)
    {
        $tipo_perfil = Auth::user()->persona?->tipo_perfil;

        if ($tipo_perfil !== 'ADMINISTRADOR') {
            return response()->json([
                'success' => false,
                'message' => 'No permitido: Solo el administrador del sistema puede cambiar los parámetros del colegio.',
            ], 403);
        }

        $colegio = (new Colegio())->get_colegio(1);
        $colegio->colegio = $request->colegio;
        $colegio->telefono = $request->telefono;
        $colegio->pais = $request->pais;
        $colegio->departamento = $request->departamento;
        $colegio->ciudad = $request->ciudad;
        $colegio->direccion = $request->direccion;
        $colegio->sitio_web = $request->sitio_web;
        $colegio->codigo_sie = $request->codigo_sie;
        // Parámetro el cual permite que al registrar asistencias se considere el horario de invierno
        $colegio->horario_invierno = $request->boolean('horario_invierno');

        $colegio->modificado_por = auth()->id();
        $colegio->ip = $request->ip();
        $colegio->dispositivo = $request->userAgent();
        $colegio->save();

        $colegio->load('modificado:id_usuario,correo');

        return response()->json([
            'success' => true,
            'message' => 'Parámetros actualizados correctamente',
            'colegio' => $colegio
        ]);
    }
}
