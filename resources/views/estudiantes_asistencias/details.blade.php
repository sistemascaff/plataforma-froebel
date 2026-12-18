@extends('layouts.app')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="text-info fw-bold mb-0">
            <i class="fa-solid fa-duotone fa-clipboard-user me-2"></i>{{ $head_title }}
        </h1>

        <div class="d-flex gap-2">
            <a class="btn btn-warning shadow-sm"
                href="{{ route('estudiantes_asistencias.editar', $estudiante_asistencia->id_estudiante_asistencia) }}">
                <i class="fa-solid fa-duotone fa-pen-to-square me-1"></i>Editar Asistencia
            </a>

            <a class="btn btn-secondary shadow-sm"
                href="{{ route('listas_asignaturas.detalles', $estudiante_asistencia->id_lista_asignatura) }}">
                <i class="fa-solid fa-duotone fa-arrow-left me-1"></i>Volver a la Lista
            </a>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header p-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-primary">
                <i class="fa-duotone fa-circle-info me-1"></i>Información Académica de la Clase
            </h5>
            <span class="badge bg-primary px-3 py-2 fs-6 shadow-sm">
                <i class="fa-duotone fa-calendar-day me-1"></i>
                {{ helper_dia_semana_a_nombre(date('N', strtotime($estudiante_asistencia->fecha))) }}
                {{ date('d/m/Y', strtotime($estudiante_asistencia->fecha)) }}
            </span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <p class="mb-1 text-muted fw-bold"><i class="fa-duotone fa-book me-1"></i>Asignatura:</p>
                    <p class="mb-0 fs-6 fw-bold text-info">
                        {{ $estudiante_asistencia->lista_asignatura->asignatura->asignatura }}
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="mb-1 text-muted fw-bold"><i class="fa-duotone fa-chalkboard-user me-1"></i>Docente Asignado:
                    </p>
                    <p class="mb-0 fs-6">
                        @if ($estudiante_asistencia->lista_asignatura->docente)
                            {{ $estudiante_asistencia->lista_asignatura->docente->persona->apellidos_nombres }}
                        @else
                            <span class="text-danger"><i class="fa-duotone fa-triangle-exclamation"></i> Sin asignar</span>
                        @endif
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="mb-1 text-muted fw-bold"><i class="fa-duotone fa-clock me-1"></i>Horario:</p>
                    <p class="mb-0 fs-6">
                        @if ($estudiante_asistencia->horario_asignatura)
                            @php
                                $esInvierno = (bool) $estudiante_asistencia->es_horario_invierno;
                                $horaInicio =
                                    $esInvierno &&
                                    !empty($estudiante_asistencia->horario_asignatura->hora_inicio_invierno)
                                        ? $estudiante_asistencia->horario_asignatura->hora_inicio_invierno
                                        : $estudiante_asistencia->horario_asignatura->hora_inicio;
                                $horaFin =
                                    $esInvierno && !empty($estudiante_asistencia->horario_asignatura->hora_fin_invierno)
                                        ? $estudiante_asistencia->horario_asignatura->hora_fin_invierno
                                        : $estudiante_asistencia->horario_asignatura->hora_fin;
                            @endphp
                            {{ $estudiante_asistencia->horario_asignatura->denominacion }}
                            ({{ date('H:i', strtotime($horaInicio)) }} -
                            {{ date('H:i', strtotime($horaFin)) }})
                            @if ($esInvierno)
                                <span class="badge bg-info text-dark ms-1">
                                    <i class="fa-solid fa-duotone fa-snowflake me-1"></i>Invierno
                                </span>
                            @endif
                            @if ($estudiante_asistencia->es_horario_no_regular)
                                <span class="badge bg-warning text-dark ms-1">No regular</span>
                            @endif
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="mb-1 text-muted fw-bold"><i class="fa-duotone fa-calendar me-1"></i>Gestión y Periodo:</p>
                    <p class="mb-0 fs-6">
                        {{ $estudiante_asistencia->lista_asignatura->periodo->gestion->anio }} -
                        {{ $estudiante_asistencia->lista_asignatura->periodo->periodo }}
                    </p>
                </div>
            </div>

            @if (!empty($estudiante_asistencia->justificacion_otros))
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="alert alert-secondary mb-0 py-2">
                            <i class="fa-duotone fa-file-certificate me-1"></i><strong>Asistencia Global por OTROS:</strong>
                            <span class="badge bg-dark">{{ $estudiante_asistencia->justificacion_otros }}</span>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @php
        $totalEstudiantes = $estudiante_asistencia->detalles_estudiantes_asistencias->count();
        $presentes = $estudiante_asistencia->detalles_estudiantes_asistencias->where('tipo', 'PRESENTE')->count();
        $atrasos = $estudiante_asistencia->detalles_estudiantes_asistencias->where('tipo', 'ATRASO')->count();
        $faltas = $estudiante_asistencia->detalles_estudiantes_asistencias->where('tipo', 'FALTA')->count();
        $licencias = $estudiante_asistencia->detalles_estudiantes_asistencias->where('tipo', 'LICENCIA')->count();
        $permisos = $estudiante_asistencia->detalles_estudiantes_asistencias->where('tipo', 'PERMISO')->count();
        $suspendidos = $estudiante_asistencia->detalles_estudiantes_asistencias->where('tipo', 'SUSPENDIDO')->count();
        $otros = $estudiante_asistencia->detalles_estudiantes_asistencias->where('tipo', 'OTROS')->count();
    @endphp

    <div class="card p-3 mb-4 shadow-sm">
        <div class="row align-items-center mb-3">
            <div class="col-12">
                <h5 class="fw-bold m-0 text-uppercase tracking-wider small text-muted">
                    <i class="fa-solid fa-chart-simple me-2 text-info"></i>Resumen de Asistencia
                </h5>
            </div>
        </div>

        <div class="row g-3">
            <!-- Registrados -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex align-items-center p-3">
                        <div class="p-3 rounded bg-secondary bg-opacity-10 text-secondary me-3">
                            <i class="fa-duotone fa-users fa-2xl"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block mb-1">Registrados</span>
                            <h3 class="fw-bold m-0 text-secondary">{{ $totalEstudiantes }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Presentes -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex align-items-center p-3">
                        <div class="p-3 rounded bg-success bg-opacity-10 text-success me-3">
                            <i class="fa-duotone fa-user-check fa-2xl"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block mb-1">Presentes</span>
                            <h3 class="fw-bold m-0 text-success">{{ $presentes }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Atrasos -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex align-items-center p-3">
                        <div class="p-3 rounded bg-warning bg-opacity-10 text-warning me-3">
                            <i class="fa-duotone fa-hourglass-half fa-2xl"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block mb-1">Atrasos</span>
                            <h3 class="fw-bold m-0 text-warning">{{ $atrasos }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Faltas -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex align-items-center p-3">
                        <div class="p-3 rounded bg-danger bg-opacity-10 text-danger me-3">
                            <i class="fa-duotone fa-user-xmark fa-2xl"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block mb-1">Faltas</span>
                            <h3 class="fw-bold m-0 text-danger">{{ $faltas }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Licencias -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex align-items-center p-3">
                        <div class="p-3 rounded bg-info bg-opacity-10 text-info me-3">
                            <i class="fa-duotone fa-file-certificate fa-2xl"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block mb-1">Licencias</span>
                            <h3 class="fw-bold m-0 text-info">{{ $licencias }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Permisos u Otros -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex align-items-center p-3">
                        <div class="p-3 rounded bg-primary bg-opacity-10 text-primary me-3">
                            <i class="fa-duotone fa-file-signature fa-2xl"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block mb-1">Permisos u Otros</span>
                            <h3 class="fw-bold m-0 text-primary">{{ $permisos + $otros }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            @if ($suspendidos > 0)
                <!-- Suspendidos -->
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body d-flex align-items-center p-3">
                            <div class="p-3 rounded bg-dark bg-opacity-10 text-danger border border-danger me-3">
                                <i class="fa-duotone fa-user-slash fa-2xl"></i>
                            </div>
                            <div>
                                <span class="text-muted small d-block mb-1">Suspendidos</span>
                                <h3 class="fw-bold m-0 text-danger">{{ $suspendidos }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header p-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-info">
                <i class="fa-solid fa-users-class me-2"></i>Detalle de Asistencia por Estudiante
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered table-striped dataTable w-100"
                    id="tabla-detalles-asistencia">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 5%;">#</th>
                            <th class="text-center" style="width: 5%;">Perfil</th>
                            <th>Estudiante</th>
                            <th class="text-center">Curso</th>
                            <th class="text-center" style="width: 22%;">Estado Registrado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($estudiante_asistencia->detalles_estudiantes_asistencias as $detalle)
                            @php
                                $tipo = $detalle->tipo;

                                $badgeClass = match ($tipo) {
                                    'PRESENTE' => 'bg-success',
                                    'ATRASO' => 'bg-warning text-dark',
                                    'FALTA' => 'bg-danger',
                                    'LICENCIA' => 'bg-info text-dark',
                                    'PERMISO' => 'bg-primary',
                                    'OTROS' => 'bg-secondary',
                                    'SUSPENDIDO' => 'bg-dark text-light border border-danger',
                                    default => 'bg-secondary',
                                };

                                $tipoTexto = match ($tipo) {
                                    'PRESENTE' => 'Presente',
                                    'ATRASO' => $detalle->tiempo_atraso
                                        ? 'Atraso (' . $detalle->tiempo_atraso . ' min)'
                                        : 'Atraso',
                                    'FALTA' => 'Falta',
                                    'LICENCIA' => 'Licencia',
                                    'PERMISO' => 'Permiso',
                                    'OTROS' => 'Otros (' .
                                        ($estudiante_asistencia->justificacion_otros ?? 'General') .
                                        ')',
                                    'SUSPENDIDO' => 'Suspendido',
                                    default => 'Desconocido',
                                };

                                $tipoIcono = match ($tipo) {
                                    'PRESENTE' => 'fa-check-circle',
                                    'ATRASO' => 'fa-hourglass-half',
                                    'FALTA' => 'fa-times-circle',
                                    'LICENCIA' => 'fa-file-certificate',
                                    'PERMISO' => 'fa-file-signature',
                                    'OTROS' => 'fa-calendar-star',
                                    'SUSPENDIDO' => 'fa-user-slash',
                                    default => 'fa-question-circle',
                                };
                            @endphp
                            <tr>
                                <td class="text-center align-middle">{{ $loop->index + 1 }}</td>
                                <td class="text-center align-middle">
                                    <img class="rounded shadow-sm zoomable-image"
                                        src="{{ $detalle->estudiante->persona->usuario->url_foto_perfil ? URL::to('/') . '/' . $detalle->estudiante->persona->usuario->url_foto_perfil : URL::to('/') . '/public/img/user.png' }}"
                                        alt="Foto" style="width:35px; height:35px; object-fit:cover;">
                                </td>
                                <td class="align-middle fw-bold">
                                    {{ $detalle->estudiante->persona->apellidos_nombres }}
                                    @if ($detalle->estudiante_suspension)
                                        <div class="mt-1">
                                            <span class="badge bg-dark text-light border border-danger mb-1">
                                                <i class="fa-duotone fa-user-slash me-1"></i>Suspensión:
                                                {{ $detalle->estudiante_suspension->motivo }}
                                            </span><br>
                                            <span class="badge bg-primary">Desde
                                                {{ date('d/m/Y H:i', strtotime($detalle->estudiante_suspension->fecha_inicio)) }}</span>
                                            <span class="badge bg-danger">Hasta
                                                {{ date('d/m/Y H:i', strtotime($detalle->estudiante_suspension->fecha_fin)) }}</span>
                                            @if ($detalle->estudiante_suspension->evidencia)
                                                <a href="{{ $detalle->estudiante_suspension->evidencia }}"
                                                    target="_blank" class="btn btn-sm btn-outline-info"
                                                    data-bs-toggle="tooltip" title="Abrir archivo en Google Drive">
                                                    <i class="fa-brands fa-google-drive"></i> Ver
                                                </a>
                                            @endif
                                        </div>
                                    @elseif ($detalle->estudiante_licencia)
                                        <div class="mt-1">
                                            <span class="badge bg-info text-dark mb-1">
                                                Licencia:
                                                {{ ucwords(str_replace('_', ' ', $detalle->estudiante_licencia->tipo)) }}
                                            </span>
                                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 mb-1"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#justificacion-detalle-{{ $detalle->estudiante_licencia->id_estudiante_licencia }}"
                                                aria-expanded="false" title="Mostrar/Ocultar justificación privada">
                                                <i class="fa-solid fa-duotone fa-eye-slash me-1"></i>Motivo
                                            </button><br>

                                            <div class="collapse mb-1"
                                                id="justificacion-detalle-{{ $detalle->estudiante_licencia->id_estudiante_licencia }}">
                                                <div
                                                    class="small fw-normal fst-italic border-start border-info border-3 ps-2 py-1 text-muted">
                                                    {{ $detalle->estudiante_licencia->justificacion }}
                                                </div>
                                            </div>

                                            <span class="badge bg-primary">Desde
                                                {{ date('d/m/Y H:i', strtotime($detalle->estudiante_licencia->fecha_inicio)) }}</span>
                                            <span class="badge bg-danger">Hasta
                                                {{ date('d/m/Y H:i', strtotime($detalle->estudiante_licencia->fecha_fin)) }}</span>
                                            @if ($detalle->estudiante_licencia->evidencia)
                                                <a href="{{ $detalle->estudiante_licencia->evidencia }}" target="_blank"
                                                    class="btn btn-sm btn-outline-info" data-bs-toggle="tooltip"
                                                    title="Abrir archivo en Google Drive">
                                                    <i class="fa-brands fa-google-drive"></i> Ver
                                                </a>
                                            @endif
                                        </div>
                                    @elseif ($tipo === 'PERMISO' && !empty($detalle->justificacion_permiso))
                                        <div class="mt-1">
                                            <span class="badge bg-primary">
                                                <i class="fa-duotone fa-file-signature me-1"></i>Motivo Permiso:
                                                {{ $detalle->justificacion_permiso }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center align-middle">
                                    <span class="badge bg-secondary curso"
                                        title="{{ $detalle->estudiante->curso->curso }}" data-bs-toggle="tooltip"
                                        data-bs-placement="left">
                                        {{ helper_abreviar_curso($detalle->estudiante->curso->curso) }}
                                    </span>
                                </td>
                                <td class="text-center align-middle">
                                    <span class="badge {{ $badgeClass }} px-3 py-2 fs-6 shadow-sm">
                                        <i class="fa-solid fa-duotone {{ $tipoIcono }} me-1"></i>{{ $tipoTexto }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header p-3">
            <h5 class="fw-bold mb-0 text-secondary">
                <i class="fa-duotone fa-shield-check me-1"></i>Datos de Trazabilidad y Auditoría
            </h5>
        </div>
        <div class="card-body">
            <div class="row g-3 fs-7">
                <div class="col-md-2">
                    <p class="mb-1 text-muted fw-bold"><i class="fa-duotone fa-user-pen me-1"></i>Registrado Por:</p>
                    <p class="mb-0">
                        {{ $estudiante_asistencia->creado->correo }}
                    </p>
                </div>
                <div class="col-md-2">
                    <p class="mb-1 text-muted fw-bold"><i class="fa-duotone fa-calendar-clock me-1"></i>Fecha y Hora
                        Registro:</p>
                    <p class="mb-0">
                        {{ date('d/m/Y H:i:s', strtotime($estudiante_asistencia->fecha_registro)) }}
                    </p>
                </div>
                <div class="col-md-2">
                    <p class="mb-1 text-muted fw-bold"><i class="fa-duotone fa-user-pen me-1"></i>Modificado Por:</p>
                    <p class="mb-0">
                        {{ $estudiante_asistencia->modificado?->correo ?? 'Sin modificar' }}
                    </p>
                </div>
                <div class="col-md-2">
                    <p class="mb-1 text-muted fw-bold"><i class="fa-duotone fa-calendar-clock me-1"></i>Fecha y Hora
                        Modificación:</p>
                    <p class="mb-0">
                        {{ $estudiante_asistencia->modificado?->correo != null ? date('d/m/Y H:i:s', strtotime($estudiante_asistencia->fecha_actualizacion)) : 'Sin modificar' }}
                    </p>
                </div>
                <div class="col-md-2">
                    <p class="mb-1 text-muted fw-bold"><i class="fa-duotone fa-network-wired me-1"></i>Dirección IP:</p>
                    <p class="mb-0"><code>{{ $estudiante_asistencia->ip ?? 'No registrada' }}</code></p>
                </div>
                <div class="col-md-2">
                    <p class="mb-1 text-muted fw-bold"><i class="fa-duotone fa-laptop-mobile me-1"></i>Dispositivo:</p>
                    <p class="mb-0 text-truncate" title="{{ $estudiante_asistencia->dispositivo }}">
                        {{ helper_recortar_texto($estudiante_asistencia->dispositivo ?? 'No registrado', 35) }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    @include('components.app.img_modal')
@endsection

@section('scripts')
    <style>
        .curso:hover {
            cursor: pointer;
            background-color: #0d6efd !important;
        }

        .fs-7 {
            font-size: 0.875rem;
        }
    </style>
    <script>
        $(document).ready(function() {
            if ($.fn.DataTable.isDataTable('#tabla-detalles-asistencia')) {
                $('#tabla-detalles-asistencia').DataTable().destroy();
            }
            $('#tabla-detalles-asistencia').DataTable({
                ...dtDefaults,
            });
        });
    </script>
@endsection
