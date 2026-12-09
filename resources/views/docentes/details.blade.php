@extends('layouts.app')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="text-info fw-bold mb-0">
            <i class="fa-solid fa-duotone fa-chalkboard-user me-2"></i>{{ $head_title }}
        </h1>

        <div class="d-flex gap-2">
            {{-- Si la ruta es /perfil mostramos el botón para desplegar el modal para cambiar contraseña --}}
            @if (request()->is('perfil'))
                <button type="button" class="btn btn-warning" data-bs-toggle="modal"
                    data-bs-target="#modal-cambiar-contrasenha">
                    <i class="fa-solid fa-duotone fa-key me-1"></i>Cambiar contraseña
                </button>
            @endif
            <a class="btn btn-outline-secondary shadow-sm" href="{{ route('docentes.index') }}">
                <i class="fa-solid fa-duotone fa-arrow-left me-1"></i>Volver
            </a>
        </div>
    </div>

    @php
        $estado = match ($docente->estado) {
            0 => 'ARCHIVADO',
            1 => 'ACTIVO',
            default => 'DESCONOCIDO',
        };
        $badgeClass = match ($docente->estado) {
            0 => 'bg-secondary',
            1 => 'bg-success',
            default => 'bg-dark',
        };
    @endphp

    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-4">
            <div class="card shadow-sm mb-4">
                <div class="card-body text-center pt-4">
                    <img class="rounded-circle img-thumbnail shadow-sm mb-3 zoomable-image"
                        style="width: 160px; height: 160px; object-fit: cover;" alt="Foto de perfil"
                        src="{{ URL::to('/') }}/{{ $docente->persona->usuario->url_foto_perfil }}">

                    <h4 class="fw-bold mb-1">
                        {{ $docente->persona->nombres_apellidos }}
                    </h4>
                    <p class="text-muted mb-3"><i class="fa-solid fa-duotone fa-id-badge me-1"></i>CI:
                        {{ $docente->persona->documento_identificacion }}
                        {{ $docente->persona->documento_complemento ? '- ' . $docente->persona->documento_complemento : '' }}
                        {{ $docente->persona->documento_expedido }}</p>

                    <span class="badge {{ $badgeClass }} fs-6 px-3 py-2 rounded-pill mb-3">
                        <i class="fa-solid fa-duotone fa-circle-user me-1"></i>{{ $estado }}
                    </span>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-info fw-bold">
                    <i class="fa-solid fa-duotone fa-key me-2"></i>Datos de Acceso
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span class="text-muted">Correo:</span>
                        <span class="fw-bold">{{ $docente->persona->usuario->correo }}</span>
                    </li>

                    @if (Auth::user()->persona?->tipo_perfil === 'ADMINISTRADOR')
                        <li class="list-group-item flex-column align-items-start border-warning border-start border-4">
                            <div class="d-flex justify-content-between w-100 mb-1">
                                <span class="text-muted">Contraseña:</span>
                                <span
                                    class="fw-bold text-muted">{{ helper_decrypt($docente->persona->usuario->contrasenha) }}</span>
                            </div>
                            <small class="text-warning-emphasis"><i class="fa-solid fa-duotone fa-circle-info"></i> Visible
                                solo para
                                ADMINISTRADOR</small>
                        </li>
                    @endif

                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span class="text-muted">Acceso al sistema:</span>
                        @if ($docente->persona->usuario->tiene_acceso)
                            <span class="badge bg-success rounded-pill px-3">SÍ</span>
                        @else
                            <span class="badge bg-danger rounded-pill px-3">NO</span>
                        @endif
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span class="text-muted">Perfil:</span>
                        <span class="fw-bold text-secondary">{{ $docente->persona->tipo_perfil }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header border-bottom-0 pt-4 pb-0">
                    <h5 class="text-info fw-bold"><i class="fa-solid fa-duotone fa-address-card me-2"></i>Información
                        Personal</h5>
                </div>
                <div class="card-body">
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Apellido paterno:</div>
                        <div class="col-sm-8 fw-bold">{{ $docente->persona->apellido_paterno }}</div>
                    </div>
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Apellido materno:</div>
                        <div class="col-sm-8 fw-bold">{{ $docente->persona->apellido_materno }}</div>
                    </div>
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Nombre/s:</div>
                        <div class="col-sm-8 fw-bold">{{ $docente->persona->nombres }}</div>
                    </div>
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Fecha de nacimiento:</div>
                        <div class="col-sm-8">{{ date('d/m/Y', strtotime($docente->persona->fecha_nacimiento)) }}</div>
                    </div>
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Sexo:</div>
                        <div class="col-sm-8">{{ $docente->persona->sexo == 'M' ? 'MASCULINO' : 'FEMENINO' }}</div>
                    </div>
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Idioma:</div>
                        <div class="col-sm-8">{{ $docente->persona->idioma }}</div>
                    </div>
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Celular:</div>
                        <div class="col-sm-8">{{ $docente->persona->celular }}</div>
                    </div>
                    <div class="row pb-2">
                        <div class="col-sm-4 text-muted">Teléfono fijo:</div>
                        <div class="col-sm-8">{{ $docente->persona->telefono }}</div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header border-bottom-0 pt-4 pb-0">
                    <h5 class="text-info fw-bold"><i class="fa-solid fa-duotone fa-graduation-cap me-2"></i>Información
                        Académica</h5>
                </div>
                <div class="card-body">
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Resp. de Nivel:</div>
                        <div class="col-sm-8 fw-bold text-primary">{{ $docente->nivel?->nivel ?: '-' }}</div>
                    </div>
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Resp. de Coordinación:</div>
                        <div class="col-sm-8 fw-bold text-primary">{{ $docente->coordinacion?->coordinacion ?: '-' }}</div>
                    </div>
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Especialidad:</div>
                        <div class="col-sm-8">{{ $docente->especialidad ?: '-' }}</div>
                    </div>
                    <div class="row border-bottom pb-2 mb-2">
                        <div class="col-sm-4 text-muted">Grado de estudios:</div>
                        <div class="col-sm-8">{{ $docente->grado_estudios }}</div>
                    </div>
                    <div class="row pb-2">
                        <div class="col-sm-4 text-muted">Domicilio:</div>
                        <div class="col-sm-8">{{ $docente->domicilio }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-5">
        <div class="card-header pt-4 pb-2 border-bottom">
            <h5 class="text-info fw-bold mb-0"><i class="fa-solid fa-duotone fa-book-open me-2"></i>Listas de asignaturas
                asignadas
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered table-striped mb-0 dataTable" id="materias">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Asignatura</th>
                            <th scope="col">Tipo de Calificación</th>
                            <th scope="col">Tipo de Bloque</th>
                            <th scope="col">Periodo</th>
                            <th scope="col">Gestión</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($docente->listas_asignaturas as $lista_asignatura)
                            <tr>
                                <td class="fw-bold">{{ $loop->index + 1 }}</td>
                                <td>{{ $lista_asignatura->asignatura->asignatura }}</td>
                                <td>
                                    <span class="badge bg-info text-dark">
                                        @php
                                            $icono =
                                                $lista_asignatura->asignatura->tipo_calificacion === 'cualitativa'
                                                    ? '<i class="fa-solid fa-comments"></i>'
                                                    : '<i class="fa-solid fa-chart-column"></i>';
                                        @endphp
                                        {!! $icono !!}
                                        {{ strtoupper($lista_asignatura->asignatura->tipo_calificacion) }}
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="badge {{ $lista_asignatura->asignatura->tipo_bloque === 'curso' ? 'bg-primary' : 'bg-danger' }}">
                                        {{ strtoupper($lista_asignatura->asignatura->tipo_bloque) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ $lista_asignatura->periodo->periodo }}
                                    </span>
                                </td>
                                <td>{{ $lista_asignatura->periodo->gestion->anio }}</td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a class="btn btn-info btn-sm"
                                            href="{{ route('listas_asignaturas.detalles', $lista_asignatura->id_lista_asignatura) }}"
                                            target="_blank" rel="noopener noreferrer" data-bs-toggle="tooltip"
                                            title="Detalles">
                                            <i class="fa-duotone fa-solid fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Tarjeta de Horario Semanal --}}
    <div class="card shadow-sm mb-5">
        <div class="card-header p-3">
            <div class="row align-items-center g-2">
                {{-- Título --}}
                <div class="col-12 col-md-auto me-md-auto text-center text-md-start">
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="fa-duotone fa-calendar-week me-1"></i>Horario Semanal
                    </h5>
                </div>

                {{-- Badges de Estado --}}
                <div class="col-12 col-md-auto">
                    <div class="d-flex flex-wrap justify-content-center justify-content-md-end gap-2">
                        <span class="badge bg-primary text-nowrap px-2 py-1 shadow-sm fs-7" id="periodo-actual-badge">
                            <i class="fa-solid fa-duotone fa-info-circle me-1"></i>Cargando...
                        </span>
                        <span class="badge bg-info text-dark text-nowrap px-2 py-1 shadow-sm fs-7"
                            id="fecha-actual-badge">
                            <i class="fa-duotone fa-calendar-day me-1"></i>Cargando...
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            {{-- Pestañas (Nav Tabs) --}}
            <ul class="nav nav-tabs nav-tabs-custom" id="tabsHorario" role="tablist">
                <!-- Se renderiza por JS -->
            </ul>

            {{-- Contenido de las Pestañas --}}
            <div class="tab-content mt-4" id="contenidoHorario">
                <div class="text-center py-5" id="cargandoHorario">
                    <i class="fa-solid fa-spinner fa-spin fa-2x text-primary"></i>
                    <p class="mt-2 text-muted fw-bold">Cargando horario...</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Si la ruta es /perfil mostramos el modal para cambiar contraseña --}}
    @if (request()->is('perfil'))
        @include('usuarios.password_change_modal')
    @endif

    @include('components.app.img_modal')
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            $(".dataTable").DataTable({
                ...dtDefaults,
            });
        });
    </script>

    {{-- Si la ruta es /perfil se aplica los scripts para cambiar contraseña --}}
    @if (request()->is('perfil'))
        @include('usuarios.password_change_scripts')
    @endif

    @include('docentes.details_horario_script')
@endsection
