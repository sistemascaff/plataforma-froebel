<div class="tab-pane fade" id="asistencias-pane" role="tabpanel" aria-labelledby="asistencias-tab" tabindex="0">
    {{-- Guía / Leyenda de la pestaña --}}
    <div class="alert alert-info border-info border-start border-4 shadow-sm mb-3 py-3" role="alert">
        <div class="d-flex align-items-start gap-3">
            <i class="fa-solid fa-duotone fa-circle-info fa-lg mt-1"></i>
            <div class="small">
                <p class="mb-2">
                    <strong>Historial de Asistencias del Estudiante:</strong>
                    En esta pestaña puedes consultar el registro cronológico de asistencias tomadas en las distintas
                    asignaturas, incluyendo la fecha, el bloque horario y el estado registrado (con los minutos de
                    retraso en caso de atraso).
                </p>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <span>
                        <span class="badge bg-warning text-dark shadow-sm me-1">
                            <i class="fa-solid fa-duotone fa-clock me-1"></i>No regular
                        </span>
                        Asistencia tomada fuera del horario habitual asignado a la asignatura.
                    </span>
                    <span>
                        <span class="badge bg-info text-dark shadow-sm me-1">
                            <i class="fa-solid fa-duotone fa-snowflake me-1"></i>Invierno
                        </span>
                        Asistencia registrada en el horario de invierno vigente del colegio.
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive pt-2">
        <table class="table table-bordered table-striped dataTable w-100" id="tabla-asistencias">
            <thead>
                <tr>
                    <th class="text-center" scope="col" style="width: 5%;">#</th>
                    <th scope="col" style="width: 15%;">Fecha</th>
                    <th scope="col">Asignatura</th>
                    <th scope="col">Horario</th>
                    <th class="text-center" scope="col" style="width: 20%;">Estado Registrado</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($estudiante->estudiantes_asistencias as $asistencia)
                    <tr>
                        <td class="text-center align-middle">{{ $loop->index + 1 }}</td>
                        <td class="align-middle fw-bold">
                            {{ date('d/m/Y', strtotime($asistencia->fecha)) }}
                        </td>
                        <td class="align-middle">
                            {{ $asistencia->lista_asignatura->asignatura->asignatura }}
                        </td>
                        <td class="align-middle">
                            @if ($asistencia->horario_asignatura)
                                @php
                                    $esInvierno = $asistencia->es_horario_invierno == 1;
                                    $horaInicio =
                                        $esInvierno && !empty($asistencia->horario_asignatura->hora_inicio_invierno)
                                            ? $asistencia->horario_asignatura->hora_inicio_invierno
                                            : $asistencia->horario_asignatura->hora_inicio;
                                @endphp
                                <span class="text-muted">
                                    {{ $asistencia->horario_asignatura->denominacion }}
                                    ({{ date('H:i', strtotime($horaInicio)) }})
                                </span>
                                @if ($asistencia->es_horario_no_regular == 1)
                                    <span class="badge bg-warning text-dark shadow-sm ms-1">
                                        <i class="fa-solid fa-duotone fa-clock me-1"></i>No regular
                                    </span>
                                @endif
                                @if ($esInvierno)
                                    <span class="badge bg-info text-dark shadow-sm ms-1">
                                        <i class="fa-solid fa-duotone fa-snowflake me-1"></i>Invierno
                                    </span>
                                @endif
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </td>
                        <td class="text-center align-middle">
                            @php
                                $tipo = $asistencia->pivot->tipo;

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

                                $textoTipo = match ($tipo) {
                                    'ATRASO' => $asistencia->pivot->tiempo_atraso
                                        ? 'ATRASO (' . $asistencia->pivot->tiempo_atraso . ' min)'
                                        : 'ATRASO',
                                    default => $tipo,
                                };

                                $icon = match ($tipo) {
                                    'PRESENTE' => '<i class="fa-solid fa-duotone fa-check-circle me-1"></i>',
                                    'ATRASO' => '<i class="fa-solid fa-duotone fa-hourglass-half me-1"></i>',
                                    'FALTA' => '<i class="fa-solid fa-duotone fa-times-circle me-1"></i>',
                                    'LICENCIA' => '<i class="fa-solid fa-duotone fa-file-medical me-1"></i>',
                                    'PERMISO' => '<i class="fa-solid fa-duotone fa-file-signature me-1"></i>',
                                    'OTROS' => '<i class="fa-solid fa-duotone fa-calendar-star me-1"></i>',
                                    'SUSPENDIDO' => '<i class="fa-solid fa-duotone fa-user-slash me-1"></i>',
                                    default => '<i class="fa-solid fa-duotone fa-question-circle me-1"></i>',
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }}">
                                {!! $icon !!}{{ $textoTipo }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
