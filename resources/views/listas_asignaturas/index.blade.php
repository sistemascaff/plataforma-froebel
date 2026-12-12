@extends('layouts.app')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="text-info fw-bold mb-0">
            <i class="fa-solid fa-duotone fa-clipboard-list me-2"></i>{{ $head_title }}
        </h1>

        <a class="btn btn-info text-dark fw-semibold shadow-sm"
            href="{{ route('listas_asignaturas.planilla_combinada.selector') }}">
            <i class="fa-solid fa-duotone fa-layer-group me-1"></i> Planilla Combinada
        </a>
    </div>

    <p class="text-justify mb-4">
        En esta sección se encuentran todas las listas de asignaturas registradas en el sistema.
    </p>

    @include('listas_asignaturas.index_filters')

    {{-- Tarjetas de métricas --}}
    @php
        $esDocente = Auth::user()->persona?->tipo_perfil === 'DOCENTE';
        $colClass = $esDocente ? 'col-12 col-sm-6 col-lg-4' : 'col-12 col-sm-6 col-lg-3';
    @endphp

    <div class="row g-3 mb-4">
        <!-- Total Listas -->
        <div class="{{ $colClass }}">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex align-items-center p-3">
                    <div class="p-3 rounded bg-primary bg-opacity-10 text-primary me-3">
                        <i class="fa-duotone fa-book-reader fa-2xl"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block mb-1">Total Listas</span>
                        <h3 id="kpi-total" class="fw-bold m-0 text-primary">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bloque Curso -->
        <div class="{{ $colClass }}">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex align-items-center p-3">
                    <div class="p-3 rounded bg-info bg-opacity-10 text-info me-3">
                        <i class="fa-duotone fa-chalkboard-user fa-2xl"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block mb-1">Bloque Curso</span>
                        <h3 id="kpi-bloque-curso" class="fw-bold m-0 text-info">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bloque Mixto -->
        <div class="{{ $colClass }}">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex align-items-center p-3">
                    <div class="p-3 rounded bg-warning bg-opacity-10 text-warning me-3">
                        <i class="fa-duotone fa-cubes fa-2xl"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block mb-1">Bloque Mixto</span>
                        <h3 id="kpi-bloque-mixto" class="fw-bold m-0 text-warning">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sin Docente (Oculta para perfil DOCENTE) -->
        @if (!$esDocente)
            <div class="{{ $colClass }}">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex align-items-center p-3">
                        <div class="p-3 rounded bg-danger bg-opacity-10 text-danger me-3">
                            <i class="fa-duotone fa-triangle-exclamation fa-2xl"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block mb-1">Sin Docente</span>
                            <h3 id="kpi-sin-docente" class="fw-bold m-0 text-danger">0</h3>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header p-3 d-flex justify-content-between align-items-center">
            <p class="mb-0">Seleccione una opción para <i class="fa-solid fa-duotone fa-file-export mx-1"></i> exportar o
                <i class="fa-solid fa-duotone fa-filter mx-1"></i> filtrar la tabla:
            </p>
            <div id="dataTable-export-buttons-container"></div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered table-striped w-100" id="dataTable">
                    <thead>
                        <tr>
                            <th class="text-center">#</th>
                            <th>Asignatura</th>
                            <th>Tipo de calificación</th>
                            <th>Tipo de bloque</th>
                            <th>Periodo</th>
                            <th>Docente</th>
                            <th>Gestión</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    @include('asignaturas.details_docentes_modal_form')
@endsection

@section('scripts')
    @include('listas_asignaturas.index_scripts')
@endsection
