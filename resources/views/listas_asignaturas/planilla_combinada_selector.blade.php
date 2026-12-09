@extends('layouts.app')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h1 class="text-info fw-bold mb-0">
            <i class="fa-solid fa-duotone fa-layer-group me-2"></i>{{ $head_title }}
        </h1>
        <a class="btn btn-secondary shadow-sm" href="{{ route('listas_asignaturas.index') }}">
            <i class="fa-solid fa-duotone fa-arrow-left me-1"></i>Volver a Listas
        </a>
    </div>

    <div class="alert alert-info border-info border-start border-4 shadow-sm mb-4 py-2 small">
        <i class="fa-solid fa-duotone fa-circle-info me-1"></i>
        Esta herramienta consolida en una sola planilla las asistencias de <b>2 o más asignaturas de bloque "curso"</b>
        que pertenezcan al mismo docente, periodo, curso y nivel.
    </div>

    {{-- PASO 1: SELECCIÓN DE DOCENTE Y PERIODO --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header p-3">
            <h5 class="fw-bold mb-0 text-primary">
                <i class="fa-solid fa-duotone fa-filter me-1"></i>Paso 1: Seleccionar Docente y Periodo
            </h5>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                @if ($tipo_perfil === 'DOCENTE')
                    <input type="hidden" id="selector-docente" value="{{ $id_docente_actual }}">
                    <div class="col-md-5">
                        <label class="form-label fw-bold text-muted mb-1">
                            <i class="fa-duotone fa-chalkboard-user me-1"></i>Docente:
                        </label>
                        <div class="form-control bg-body-tertiary fw-bold">
                            {{ Auth::user()->persona?->nombres_apellidos }}
                        </div>
                    </div>
                @else
                    <div class="col-md-5">
                        <label for="selector-docente" class="form-label fw-bold text-muted mb-1">
                            <i class="fa-duotone fa-chalkboard-user me-1"></i>Docente:
                        </label>
                        <select class="form-select" id="selector-docente" style="width: 100%;">
                            <option value="">Seleccione un docente...</option>
                            @foreach ($docentes as $docente)
                                <option value="{{ $docente->id_docente }}">
                                    {{ $docente->persona->nombres_apellidos }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-md-4">
                    <label for="selector-periodo" class="form-label fw-bold text-muted mb-1">
                        <i class="fa-duotone fa-calendar me-1"></i>Gestión y Periodo:
                    </label>
                    <select class="form-select" id="selector-periodo" style="width: 100%;">
                        <option value="">Seleccione un periodo...</option>
                        @foreach ($periodos as $periodo)
                            <option value="{{ $periodo->id_periodo }}"
                                {{ $periodo->id_periodo == $id_periodo_actual ? 'selected' : '' }}>
                                {{ $periodo->gestion->anio }} - {{ $periodo->periodo }}
                                {{ $periodo->estado == 1 ? '(ACTIVO)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <button type="button" class="btn btn-primary w-100 fw-bold shadow-sm" id="btn-buscar-combinables">
                        <i class="fa-solid fa-duotone fa-magnifying-glass me-1"></i>Buscar Cursos
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- PASO 2: CURSOS COMBINABLES DETECTADOS --}}
    <div id="contenedor-resultados-combinables">
        <div class="card shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="fa-solid fa-duotone fa-chalkboard-user fa-3x mb-3 text-secondary"></i>
                <h5 class="fw-bold">Seleccione un docente y un periodo</h5>
                <p class="mb-0">Aquí aparecerán los cursos con 2 o más asignaturas compatibles para combinar.</p>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @include('listas_asignaturas.planilla_combinada_selector_scripts')
@endsection
