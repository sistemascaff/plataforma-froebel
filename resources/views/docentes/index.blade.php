@extends('layouts.app')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="text-info fw-bold mb-0"><i class="fa-solid fa-duotone fa-chalkboard-user me-2"></i>{{ $head_title }}
        </h1>
        <button type="button" class="btn btn-success shadow-sm btn-crear" data-bs-toggle="modal"
            data-bs-target="#modal-formulario">
            <i class="fa-solid fa-duotone fa-plus me-1"></i>Crear docente
        </button>
    </div>

    @include('docentes.index_filters')

    {{-- Tarjetas de métricas --}}
    <div class="row g-3 mb-4">
        <!-- Total Docentes -->
        <div class="col-12 col-sm-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex align-items-center p-3">
                    <div class="p-3 rounded bg-primary bg-opacity-10 text-primary me-3">
                        <i class="fa-duotone fa-chalkboard-user fa-2xl"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block mb-1">Total Docentes</span>
                        <h3 id="kpi-total" class="fw-bold m-0 text-primary">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Varones -->
        <div class="col-12 col-sm-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex align-items-center p-3">
                    <div class="p-3 rounded bg-info bg-opacity-10 text-info me-3">
                        <i class="fa-duotone fa-mars fa-2xl"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block mb-1">Total Varones</span>
                        <h3 id="kpi-varones" class="fw-bold m-0 text-info">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Mujeres -->
        <div class="col-12 col-sm-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex align-items-center p-3">
                    <div class="p-3 rounded bg-danger bg-opacity-10 text-danger me-3">
                        <i class="fa-duotone fa-venus fa-2xl"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block mb-1">Total Mujeres</span>
                        <h3 id="kpi-mujeres" class="fw-bold m-0 text-danger">0</h3>
                    </div>
                </div>
            </div>
        </div>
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
                            <th class="text-center">Acciones</th>
                            <th class="text-center">Foto de perfil</th>
                            <th>Ap. paterno</th>
                            <th>Ap. materno</th>
                            <th>Nombres</th>
                            <th>C.I.</th>
                            <th>C.I. Complemento</th>
                            <th>C.I. Expedido</th>
                            <th>F. Nacimiento</th>
                            <th class="text-center">Sexo</th>
                            <th>Idioma</th>
                            <th>Celular</th>
                            <th>Teléfono</th>
                            <th>Tipo de perfil</th>
                            <th>Correo</th>
                            <th class="text-center">Tiene acceso</th>
                            <th>Responsable de nivel</th>
                            <th>Responsable de coordinación</th>
                            <th>Especialidad</th>
                            <th>Grado de estudios</th>
                            <th>Domicilio</th>
                            <th class="text-center">Estado</th>
                            <th>F. Registro</th>
                            <th>F. Actualización</th>
                            <th>F. Archivado</th>
                            <th>Creado por</th>
                            <th>Modificado por</th>
                            <th>Archivado por</th>
                            <th>Ip</th>
                            <th>Dispositivo</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    @include('docentes.modal_form')
    @include('components.app.img_modal')
@endsection

@section('scripts')
    @include('docentes.index_scripts')
@endsection
