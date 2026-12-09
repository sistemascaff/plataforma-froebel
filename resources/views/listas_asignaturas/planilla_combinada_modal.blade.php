@php
    $idsSeleccionadosModal =
        isset($planilla['ids_listas']) && ($planilla['es_combinada'] ?? false)
            ? $planilla['ids_listas']
            : $listas_combinables->pluck('id_lista_asignatura')->toArray();
@endphp

<div class="modal fade" id="modalPlanillaCombinada" tabindex="-1" aria-labelledby="modalPlanillaCombinadaLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="modalPlanillaCombinadaLabel">
                    <i class="fa-solid fa-duotone fa-layer-group me-2"></i>Combinar Planillas de Asistencia
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Cerrar"></button>
            </div>

            <form id="form-modal-planilla-combinada" action="{{ route('listas_asignaturas.planilla_combinada') }}"
                method="GET">
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="fa-solid fa-duotone fa-circle-info me-1"></i>
                        Seleccione al menos <b>2 asignaturas</b> del curso
                        <b>{{ $lista_asignatura->asignatura->curso?->curso ?? '' }}</b>
                        para generar la planilla consolidada.
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="check-todas-combinables">
                            <label class="form-check-label fw-bold" for="check-todas-combinables">
                                Seleccionar / Desmarcar todas
                            </label>
                        </div>
                        <span class="badge bg-info text-dark" id="contador-combinables-modal">
                            {{ count($idsSeleccionadosModal) }} seleccionadas
                        </span>
                    </div>

                    <div class="list-group mb-3">
                        @foreach ($listas_combinables as $listaComb)
                            @php
                                $estaMarcada = in_array($listaComb->id_lista_asignatura, $idsSeleccionadosModal);
                                $abrev = $listaComb->asignatura->materia?->abreviatura;
                            @endphp
                            <label
                                class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2"
                                style="cursor: pointer;">
                                <div class="d-flex align-items-center gap-2">
                                    <input class="form-check-input check-lista-combinable mt-0" type="checkbox"
                                        name="listas[]" value="{{ $listaComb->id_lista_asignatura }}"
                                        {{ $estaMarcada ? 'checked' : '' }}>
                                    <div>
                                        @if ($abrev)
                                            <span class="badge bg-primary me-1">{{ $abrev }}</span>
                                        @endif
                                        <span class="fw-semibold">{{ $listaComb->asignatura->asignatura }}</span>
                                    </div>
                                </div>
                                <span class="badge bg-secondary">
                                    {{ $listaComb->asistencias_activas_count ?? 0 }} asist.
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @if (!empty($planilla['meses_periodo']))
                        <div class="row align-items-center g-2">
                            <div class="col-md-5">
                                <label for="modal-filtro-mes" class="form-label fw-bold mb-0 small text-muted">
                                    <i class="fa-solid fa-duotone fa-calendar-days me-1"></i>Rango de fechas (Opcional):
                                </label>
                            </div>
                            <div class="col-md-7">
                                <select class="form-select form-select-sm" name="mes" id="modal-filtro-mes">
                                    <option value="">Todo el periodo</option>
                                    @foreach ($planilla['meses_periodo'] as $m)
                                        <option value="{{ $m['numero'] }}"
                                            {{ ($planilla['encabezado']['mes_filtro'] ?? null) == $m['numero'] ? 'selected' : '' }}>
                                            Solo {{ $m['nombre'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary shadow-sm" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary fw-bold shadow-sm" id="btn-generar-combinada-modal">
                        <i class="fa-solid fa-duotone fa-table-list me-1"></i>Generar Planilla Combinada
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const formModal = document.getElementById('form-modal-planilla-combinada');
        if (!formModal) return;

        const checkTodas = document.getElementById('check-todas-combinables');
        const checkboxes = formModal.querySelectorAll('.check-lista-combinable');
        const contadorBadge = document.getElementById('contador-combinables-modal');
        const btnGenerar = document.getElementById('btn-generar-combinada-modal');

        function actualizarEstadoModal() {
            const marcados = formModal.querySelectorAll('.check-lista-combinable:checked').length;
            contadorBadge.textContent = `${marcados} seleccionada${marcados === 1 ? '' : 's'}`;
            checkTodas.checked = checkboxes.length > 0 && marcados === checkboxes.length;
            btnGenerar.disabled = marcados < 2;
        }

        checkTodas.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = checkTodas.checked);
            actualizarEstadoModal();
        });

        checkboxes.forEach(cb => cb.addEventListener('change', actualizarEstadoModal));

        formModal.addEventListener('submit', function(e) {
            const marcados = formModal.querySelectorAll('.check-lista-combinable:checked').length;
            if (marcados < 2) {
                e.preventDefault();
                Swal.fire({
                    theme: localStorage.getItem('theme') || 'dark',
                    icon: 'warning',
                    title: 'Selección insuficiente',
                    text: 'Debes seleccionar al menos 2 asignaturas para combinar planillas.'
                });
                return;
            }
            // Evitar enviar ?mes= vacío en la URL
            const selectMes = document.getElementById('modal-filtro-mes');
            if (selectMes && !selectMes.value) {
                selectMes.disabled = true;
            }
        });

        actualizarEstadoModal();
    });
</script>
