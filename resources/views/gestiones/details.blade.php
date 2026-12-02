@extends('layouts.app')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="text-info fw-bold mb-0">
            <i class="fa-solid fa-duotone fa-calendar"></i> {{ $head_title }}
        </h1>
        <a class="btn btn-secondary shadow-sm" href="{{ route('gestiones.index') }}">
            <i class="fa-solid fa-duotone fa-arrow-left"></i> Volver
        </a>
    </div>

    @php
        $estado = match ($gestion->estado) {
            0 => 'ARCHIVADO',
            1 => 'ACTIVO',
            default => 'DESCONOCIDO',
        };
        $badgeClass = match ($gestion->estado) {
            0 => 'bg-secondary',
            1 => 'bg-success',
            default => 'bg-secondary',
        };
        $esAdmin = Auth::user()->persona?->tipo_perfil === 'ADMINISTRADOR';
        $promocionRealizada = !is_null($gestion->promocion_realizada_en);
    @endphp

    {{-- Tarjeta de Información General de la Gestión --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fa-solid fa-duotone fa-circle-info me-2"></i>Información de la Gestión</h5>
            <span class="badge {{ $badgeClass }} fs-6">{{ $estado }}</span>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="{{ $esAdmin ? 'col-md-4' : 'col-md-12' }}">
                    <label class="text-muted small text-uppercase">Año de Gestión</label>
                    <p class="fs-5 fw-semibold mb-0">{{ $gestion->anio }}</p>
                </div>

                {{-- Sección de Promoción Anual (exclusiva para ADMINISTRADOR) --}}
                @if ($esAdmin)
                    <div class="col-md-8 border-start-md">
                        <label class="text-muted small text-uppercase d-block mb-1">
                            Cierre de Gestión — Promoción Anual de Estudiantes
                        </label>

                        <div id="contenedor-promocion" class="d-flex flex-wrap align-items-center gap-2">
                            @if ($promocionRealizada)
                                <button type="button" class="btn btn-secondary shadow-sm" disabled>
                                    <i class="fa-solid fa-duotone fa-lock me-1"></i>
                                    Promoción realizada
                                    ({{ \Carbon\Carbon::parse($gestion->promocion_realizada_en)->format('d/m/Y H:i') }})
                                </button>

                                @if (!empty($gestion->promocion_log_path))
                                    <a href="{{ route('gestiones.promocion.log', $gestion->id_gestion) }}"
                                        class="btn btn-outline-info shadow-sm">
                                        <i class="fa-solid fa-duotone fa-file-lines me-1"></i>
                                        Descargar Log (.txt)
                                    </a>
                                @endif

                                @if ($gestion->promocion_usuario)
                                    <small class="text-muted w-100 mt-1">
                                        Ejecutado por: <b>{{ $gestion->promocion_usuario->correo }}</b>
                                    </small>
                                @endif
                            @else
                                <button type="button" class="btn btn-danger shadow-sm" id="btn-promover-estudiantes">
                                    <i class="fa-solid fa-duotone fa-graduation-cap me-1"></i>
                                    Promover estudiantes de la gestión {{ $gestion->anio }}
                                </button>
                                <small class="text-muted w-100 mt-1">
                                    <i class="fa-solid fa-duotone fa-triangle-exclamation text-warning me-1"></i>
                                    Acción irreversible de fin de gestión. Requiere que todos los periodos estén cerrados.
                                </small>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Contenedor Principal Unificado con Nav-Tabs --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header p-0 border-bottom-0">
            @include('gestiones.details_nav_tabs')
        </div>

        <div class="card-body p-4">
            <div class="tab-content" id="gestionTabsContent">

                {{-- TAB 1: PERIODOS --}}
                @include('gestiones.details_periodos')

                {{-- TAB 2: DIMENSIONES --}}
                @include('gestiones.details_dimensiones')

                {{-- TAB 3: MALLAS CURRICULARES --}}
                @include('gestiones.details_mallas_curriculares')

                {{-- TAB 4: HORARIOS DE ASIGNATURAS --}}
                @include('gestiones.details_horarios_asignaturas')
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @include('gestiones.details_scripts')
@endsection
