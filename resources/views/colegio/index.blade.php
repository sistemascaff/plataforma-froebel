@extends('layouts.app')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="text-info fw-bold mb-0">
            <i class="fa-solid fa-duotone fa-school me-2"></i> {{ $head_title }}
        </h1>
        @if ($esAdmin)
            <span class="badge bg-success px-3 py-2 fs-6 shadow-sm">
                <i class="fa-solid fa-duotone fa-shield-halved me-1"></i> Modo Edición (Administrador)
            </span>
        @else
            <span class="badge bg-secondary px-3 py-2 fs-6 shadow-sm">
                <i class="fa-solid fa-duotone fa-eye me-1"></i> Solo Lectura
            </span>
        @endif
    </div>

    <div class="alert alert-info border-info border-start border-4 shadow-sm mb-4 d-flex align-items-center" role="alert">
        <i class="fa-solid fa-duotone fa-circle-info fa-2x me-3"></i>
        <div>
            <h5 class="alert-heading fw-bold mb-1">Parámetros Institucionales</h5>
            <p class="mb-0">
                Desde este módulo se gestionan los datos generales del colegio y el parámetro de
                <strong>Horario de Invierno</strong>, el cual determina si al registrar asistencias se consideran los
                horarios ajustados.
            </p>
        </div>
    </div>

    <form id="form-colegio">
        @csrf
        @method('PUT')

        {{-- Tarjeta destacada: Configuración de Horario de Invierno --}}
        <div class="card shadow-sm mb-4 border-start border-4 {{ $colegio->horario_invierno ? 'border-primary' : 'border-secondary' }}"
            id="card-horario-invierno">
            <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 p-4">
                <div>
                    <h5 class="fw-bold mb-1 d-flex align-items-center gap-2">
                        <i class="fa-solid fa-duotone fa-snowflake text-info"></i>
                        Horario de Invierno
                        <span id="badge-horario-invierno"
                            class="badge {{ $colegio->horario_invierno ? 'bg-primary' : 'bg-secondary' }} ms-1">
                            {{ $colegio->horario_invierno ? 'ACTIVO' : 'INACTIVO' }}
                        </span>
                    </h5>
                    <p class="text-muted mb-0">
                        Al activar esta opción, el sistema considerará el horario de invierno al momento de registrar
                        asistencias.
                    </p>
                </div>

                <div class="form-check form-switch fs-4 mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="horario_invierno"
                        name="horario_invierno" value="1" {{ $colegio->horario_invierno ? 'checked' : '' }}
                        {{ !$esAdmin ? 'disabled' : '' }}>
                    <label class="form-check-label fs-6 fw-semibold ms-1" for="horario_invierno"
                        id="label-horario-invierno">
                        {{ $colegio->horario_invierno ? 'Habilitado' : 'Deshabilitado' }}
                    </label>
                </div>
            </div>
        </div>

        {{-- Tarjeta principal: Datos Generales del Colegio --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header p-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-primary">
                    <i class="fa-solid fa-duotone fa-building-columns me-2"></i> Datos Generales de la Institución
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="colegio" class="form-label fw-bold">
                            Nombre del Colegio <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="colegio" name="colegio"
                            value="{{ $colegio->colegio }}" required {{ !$esAdmin ? 'disabled' : '' }}>
                    </div>

                    <div class="col-md-4">
                        <label for="codigo_sie" class="form-label fw-bold">Código SIE</label>
                        <input type="text" class="form-control" id="codigo_sie" name="codigo_sie"
                            value="{{ $colegio->codigo_sie }}" {{ !$esAdmin ? 'disabled' : '' }}>
                    </div>

                    <div class="col-md-4">
                        <label for="telefono" class="form-label fw-bold">Teléfono</label>
                        <input type="text" class="form-control" id="telefono" name="telefono"
                            value="{{ $colegio->telefono }}" {{ !$esAdmin ? 'disabled' : '' }}>
                    </div>

                    <div class="col-md-8">
                        <label for="sitio_web" class="form-label fw-bold">Sitio Web</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-duotone fa-globe"></i></span>
                            <input type="text" class="form-control" id="sitio_web" name="sitio_web"
                                value="{{ $colegio->sitio_web }}" placeholder="https://ejemplo.edu.bo"
                                {{ !$esAdmin ? 'disabled' : '' }}>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label for="pais" class="form-label fw-bold">País</label>
                        <input type="text" class="form-control" id="pais" name="pais"
                            value="{{ $colegio->pais }}" {{ !$esAdmin ? 'disabled' : '' }}>
                    </div>

                    <div class="col-md-4">
                        <label for="departamento" class="form-label fw-bold">Departamento</label>
                        <input type="text" class="form-control" id="departamento" name="departamento"
                            value="{{ $colegio->departamento }}" {{ !$esAdmin ? 'disabled' : '' }}>
                    </div>

                    <div class="col-md-4">
                        <label for="ciudad" class="form-label fw-bold">Ciudad</label>
                        <input type="text" class="form-control" id="ciudad" name="ciudad"
                            value="{{ $colegio->ciudad }}" {{ !$esAdmin ? 'disabled' : '' }}>
                    </div>

                    <div class="col-12">
                        <label for="direccion" class="form-label fw-bold">Dirección</label>
                        <input type="text" class="form-control" id="direccion" name="direccion"
                            value="{{ $colegio->direccion }}" {{ !$esAdmin ? 'disabled' : '' }}>
                    </div>
                </div>
            </div>

            @if ($esAdmin)
                <div class="card-footer p-3 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary" id="btn-guardar">
                        <i class="fa-solid fa-duotone fa-floppy-disk me-1"></i> Guardar Parámetros
                    </button>
                </div>
            @endif
        </div>
    </form>

    {{-- Tarjeta de Auditoría --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header p-3">
            <h6 class="fw-bold mb-0 text-muted">
                <i class="fa-solid fa-duotone fa-clock-rotate-left me-2"></i> Información de Auditoría
            </h6>
        </div>
        <div class="card-body">
            <div class="row g-3 small">
                <div class="col-md-3">
                    <p class="mb-1 text-muted fw-bold">F. Registro:</p>
                    <p class="mb-0">
                        {{ $colegio->fecha_registro ? date('d/m/Y H:i:s', strtotime($colegio->fecha_registro)) : 'N/A' }}
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="mb-1 text-muted fw-bold">Creado por:</p>
                    <p class="mb-0">{{ $colegio->creado?->correo ?? 'N/A' }}</p>
                </div>
                <div class="col-md-3">
                    <p class="mb-1 text-muted fw-bold">F. Actualización:</p>
                    <p class="mb-0" id="audit-fecha-actualizacion">
                        {{ $colegio->fecha_actualizacion ? date('d/m/Y H:i:s', strtotime($colegio->fecha_actualizacion)) : 'N/A' }}
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="mb-1 text-muted fw-bold">Modificado por:</p>
                    <p class="mb-0" id="audit-modificado-por">
                        {{ $colegio->modificado?->correo ?? 'N/A' }}
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="mb-1 text-muted fw-bold">IP:</p>
                    <p class="mb-0" id="audit-ip">{{ $colegio->ip ?? 'N/A' }}</p>
                </div>
                <div class="col-md-9">
                    <p class="mb-1 text-muted fw-bold">Dispositivo:</p>
                    <p class="mb-0 text-break" id="audit-dispositivo">{{ $colegio->dispositivo ?? 'N/A' }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const switchInvierno = $('#horario_invierno');
            const badgeInvierno = $('#badge-horario-invierno');
            const labelInvierno = $('#label-horario-invierno');
            const cardInvierno = $('#card-horario-invierno');

            // Actualización visual inmediata del estado del switch
            switchInvierno.on('change', function() {
                const activo = $(this).is(':checked');
                badgeInvierno
                    .text(activo ? 'ACTIVO' : 'INACTIVO')
                    .toggleClass('bg-primary', activo)
                    .toggleClass('bg-secondary', !activo);
                labelInvierno.text(activo ? 'Habilitado' : 'Deshabilitado');
                cardInvierno
                    .toggleClass('border-primary', activo)
                    .toggleClass('border-secondary', !activo);
            });

            @if ($esAdmin)
                $('#form-colegio').on('submit', function(e) {
                    e.preventDefault();

                    const btn = $('#btn-guardar');
                    const textoOriginal = btn.html();
                    btn.prop('disabled', true).html(
                        '<i class="fa-solid fa-spinner fa-spin me-1"></i> Guardando...'
                    );

                    $.ajax({
                        url: "{{ route('colegio.update') }}", // Ajusta al nombre real de tu ruta
                        type: "PUT",
                        data: $(this).serialize(),
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    theme: localStorage.getItem('theme') || 'dark',
                                    icon: 'success',
                                    title: 'Actualizado',
                                    text: response.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                });

                                if (response.colegio) {
                                    $('#audit-ip').text(response.colegio.ip ?? 'N/A');
                                    $('#audit-dispositivo').text(response.colegio.dispositivo ??
                                        'N/A');
                                }
                            }
                        },
                        error: function(xhr) {
                            const msg = xhr.responseJSON?.message ||
                                'Ocurrió un error al actualizar los parámetros.';
                            Swal.fire({
                                theme: localStorage.getItem('theme') || 'dark',
                                icon: 'error',
                                title: 'Error',
                                text: msg
                            });
                        },
                        complete: function() {
                            btn.prop('disabled', false).html(textoOriginal);
                        }
                    });
                });
            @endif
        });
    </script>
@endsection
