<script>
    $(document).ready(function() {
        const ES_DOCENTE = "{{ $tipo_perfil }}" === 'DOCENTE';
        const URL_COMBINABLES = "{{ route('listas_asignaturas.planilla_combinada.combinables') }}";
        const URL_PLANILLA_COMBINADA = "{{ route('listas_asignaturas.planilla_combinada') }}";
        const isDark = localStorage.getItem('theme') === 'dark';

        if (!ES_DOCENTE) {
            $('#selector-docente').select2({
                width: '100%',
                language: 'es',
                placeholder: 'Buscar y seleccionar docente...',
                dropdownCssClass: isDark ? 'bg-dark text-white' : '',
                selectionCssClass: isDark ? 'bg-dark text-white' : '',
                matcher: typeof matchFlexible === 'function' ? matchFlexible : undefined,
            });
        }

        $('#selector-periodo').select2({
            width: '100%',
            language: 'es',
            placeholder: 'Seleccione un periodo...',
            dropdownCssClass: isDark ? 'bg-dark text-white' : '',
            selectionCssClass: isDark ? 'bg-dark text-white' : '',
        });

        function escaparHtml(texto) {
            if (!texto) return '';
            return String(texto).replace(/[&<>"']/g, m => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            } [m]));
        }

        function buscarCursosCombinables() {
            const idDocente = $('#selector-docente').val();
            const idPeriodo = $('#selector-periodo').val();

            if (!idDocente || !idPeriodo) {
                Swal.fire({
                    theme: localStorage.getItem('theme') || 'dark',
                    icon: 'warning',
                    title: 'Campos requeridos',
                    text: 'Debes seleccionar un docente y un periodo académico.'
                });
                return;
            }

            const $contenedor = $('#contenedor-resultados-combinables');
            const $btn = $('#btn-buscar-combinables');
            const htmlBtnOriginal = $btn.html();

            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>Buscando...');
            $contenedor.html(`
                <div class="card shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="fa-solid fa-spinner fa-spin fa-2x text-primary mb-2"></i>
                        <p class="mb-0 text-muted fw-bold">Buscando cursos con asignaturas combinables...</p>
                    </div>
                </div>
            `);

            $.ajax({
                url: URL_COMBINABLES,
                type: 'GET',
                data: {
                    id_docente: idDocente,
                    id_periodo: idPeriodo
                },
                success: function(response) {
                    const cursos = response.data || [];

                    if (cursos.length === 0) {
                        $contenedor.html(`
                            <div class="card shadow-sm">
                                <div class="card-body text-center py-5 text-muted">
                                    <i class="fa-solid fa-duotone fa-folder-open fa-3x mb-3 text-secondary"></i>
                                    <h5 class="fw-bold">No se encontraron cursos combinables</h5>
                                    <p class="mb-0">
                                        El docente seleccionado no tiene cursos con <b>2 o más asignaturas de bloque "curso"</b>
                                        asignadas en este periodo (o están fuera de tu alcance de nivel/coordinación).
                                    </p>
                                </div>
                            </div>
                        `);
                        return;
                    }

                    let htmlCards = `
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold text-primary mb-0">
                                <i class="fa-solid fa-duotone fa-list-check me-1"></i>
                                Paso 2: Cursos encontrados (${cursos.length})
                            </h5>
                            <span class="text-muted small">Desmarca las materias que no desees incluir en la planilla</span>
                        </div>
                        <div class="row g-4">
                    `;

                    cursos.forEach((cursoObj, idx) => {
                        let itemsHtml = '';
                        cursoObj.listas.forEach(lista => {
                            const badgeAbrev = lista.abreviatura ?
                                `<span class="badge bg-primary me-1">${escaparHtml(lista.abreviatura)}</span>` :
                                '';
                            itemsHtml += `
                                <label class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2" style="cursor: pointer;">
                                    <div class="d-flex align-items-center gap-2">
                                        <input class="form-check-input check-item-curso mt-0" type="checkbox"
                                            name="listas[]" value="${lista.id_lista_asignatura}" checked>
                                        <div>
                                            ${badgeAbrev}
                                            <span class="fw-semibold">${escaparHtml(lista.asignatura)}</span>
                                        </div>
                                    </div>
                                    <span class="badge bg-secondary">${lista.asistencias_count} asist.</span>
                                </label>
                            `;
                        });

                        htmlCards += `
                            <div class="col-lg-6">
                                <div class="card shadow-sm h-100 border-primary-subtle">
                                    <div class="card-header p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div>
                                            <h6 class="fw-bold text-info mb-0">${escaparHtml(cursoObj.curso)}</h6>
                                            <small class="text-muted">${escaparHtml(cursoObj.nivel)}</small>
                                        </div>
                                        <span class="badge bg-info text-dark contador-curso">
                                            ${cursoObj.listas.length} / ${cursoObj.listas.length} seleccionadas
                                        </span>
                                    </div>
                                    <form action="${URL_PLANILLA_COMBINADA}" method="GET" class="form-generar-curso d-flex flex-column flex-grow-1">
                                        <div class="card-body">
                                            <div class="form-check mb-2">
                                                <input class="form-check-input check-todos-curso" type="checkbox" id="check-todos-${idx}" checked>
                                                <label class="form-check-label small fw-bold text-muted" for="check-todos-${idx}">
                                                    Seleccionar / Desmarcar todas
                                                </label>
                                            </div>
                                            <div class="list-group">
                                                ${itemsHtml}
                                            </div>
                                        </div>
                                        <div class="card-footer p-3 d-flex justify-content-end">
                                            <button type="submit" class="btn btn-success fw-bold shadow-sm btn-submit-curso">
                                                <i class="fa-solid fa-duotone fa-table-list me-1"></i>Generar Planilla Combinada
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        `;
                    });

                    htmlCards += '</div>';
                    $contenedor.html(htmlCards);
                },
                error: function(xhr) {
                    const msg = xhr.responseJSON?.message ||
                        'Ocurrió un error al consultar las asignaturas combinables.';
                    $contenedor.html(`
                        <div class="alert alert-danger shadow-sm">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>${escaparHtml(msg)}
                        </div>
                    `);
                },
                complete: function() {
                    $btn.prop('disabled', false).html(htmlBtnOriginal);
                }
            });
        }

        // Eventos del Paso 1
        $('#btn-buscar-combinables').on('click', buscarCursosCombinables);

        $('#selector-docente, #selector-periodo').on('change', function() {
            if ($('#selector-docente').val() && $('#selector-periodo').val()) {
                buscarCursosCombinables();
            }
        });

        // Delegación de eventos para los formularios dinámicos del Paso 2
        $('#contenedor-resultados-combinables').on('change', '.check-todos-curso', function() {
            const $form = $(this).closest('.form-generar-curso');
            $form.find('.check-item-curso').prop('checked', $(this).is(':checked')).trigger('change');
        });

        $('#contenedor-resultados-combinables').on('change', '.check-item-curso', function() {
            const $card = $(this).closest('.card');
            const $form = $(this).closest('.form-generar-curso');
            const total = $form.find('.check-item-curso').length;
            const marcados = $form.find('.check-item-curso:checked').length;

            $form.find('.check-todos-curso').prop('checked', total > 0 && marcados === total);
            $card.find('.contador-curso').text(`${marcados} / ${total} seleccionadas`);
            $form.find('.btn-submit-curso').prop('disabled', marcados < 2);
        });

        $('#contenedor-resultados-combinables').on('submit', '.form-generar-curso', function(e) {
            const marcados = $(this).find('.check-item-curso:checked').length;
            if (marcados < 2) {
                e.preventDefault();
                Swal.fire({
                    theme: localStorage.getItem('theme') || 'dark',
                    icon: 'warning',
                    title: 'Selección insuficiente',
                    text: 'Debes seleccionar al menos 2 asignaturas.'
                });
            }
        });

        // Si el usuario es DOCENTE y ya tiene un periodo activo preseleccionado, cargamos automáticamente
        if (ES_DOCENTE && $('#selector-docente').val() && $('#selector-periodo').val()) {
            buscarCursosCombinables();
        }
    });
</script>
