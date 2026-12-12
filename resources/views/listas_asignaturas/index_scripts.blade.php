<script>
    const AUTH_PERFIL = '{{ Auth::user()->persona?->tipo_perfil }}';
    const ES_ADMINISTRADOR = AUTH_PERFIL === 'ADMINISTRADOR';
    const ROLES_PERMITIDOS = ['DIRECTOR DE NIVEL', 'COORDINADOR'];
    const PUEDE_EDITAR_DOCENTES = ROLES_PERMITIDOS.includes(AUTH_PERFIL) || ES_ADMINISTRADOR;

    function cargarDocentesSelect() {
        $.ajax({
            url: "{{ route('docentes.listar') }}",
            type: "GET",
            dataType: "json",
            success: function(response) {
                let $select = $("#docente");
                $select.empty().append('<option value="">Ninguno</option>');
                $.each(response.data, function(i, docente) {
                    if (docente.estado == 1) {
                        $select.append(
                            `<option value="${docente.id_docente}">${docente.persona.nombres_apellidos}</option>`
                        );
                    }
                });
            }
        });
    }

    $(document).ready(function() {
        if (PUEDE_EDITAR_DOCENTES) {
            cargarDocentesSelect();
        }

        $('#docente').select2({
            width: '100%',
            language: "es",
            dropdownCssClass: localStorage.getItem('theme') == 'dark' ? 'bg-dark text-white' : '',
            selectionCssClass: localStorage.getItem('theme') == 'dark' ? 'bg-dark text-white' : '',
            dropdownParent: $('#modal-formulario'),
            matcher: matchFlexible,
        });

        $('#filter_id_curso, #filter_id_docente').select2({
            language: "es",
            dropdownCssClass: localStorage.getItem('theme') == 'dark' ? 'bg-dark text-white' : '',
            selectionCssClass: localStorage.getItem('theme') == 'dark' ? 'bg-dark text-white' : '',
            matcher: matchFlexible,
        });

        $("#dataTable").DataTable({
            processing: true,
            ajax: {
                url: "{{ route('listas_asignaturas.listar') }}", // Ruta de Laravel
                type: "GET",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: function(d) {
                    d.id_nivel = $('#filter_id_nivel').val();
                    d.id_coordinacion = $('#filter_id_coordinacion').val();
                    d.id_curso = $('#filter_id_curso').val();
                    d.tipo_calificacion = $('#filter_tipo_calificacion').val();
                    d.tipo_bloque = $('#filter_tipo_bloque').val();
                    d.id_docente = $('#filter_id_docente').val();
                    d.id_gestion = $('#filter_id_gestion').val();
                    d.id_periodo = $('#filter_id_periodo').val();
                },
                error: function(xhr, error, thrown) {
                    console.error("Error al cargar los datos:", error);
                }
            },
            drawCallback: function(settings) {
                let api = this.api();
                let filteredData = api.rows({
                    search: 'applied'
                }).data().toArray();

                let kpiTotal = filteredData.length;
                let kpiBloqueCurso = 0;
                let kpiBloqueMixto = 0;
                let kpiSinDocente = 0;

                filteredData.forEach(row => {
                    const tipoBloque = row.asignatura?.tipo_bloque;
                    if (tipoBloque === 'curso') {
                        kpiBloqueCurso++;
                    } else if (tipoBloque === 'mixto') {
                        kpiBloqueMixto++;
                    }

                    if (AUTH_PERFIL !== 'DOCENTE' && !row.docente?.persona
                        ?.nombres_apellidos) {
                        kpiSinDocente++;
                    }
                });

                $('#kpi-total').text(kpiTotal);
                $('#kpi-bloque-curso').text(kpiBloqueCurso);
                $('#kpi-bloque-mixto').text(kpiBloqueMixto);

                if (AUTH_PERFIL !== 'DOCENTE') {
                    $('#kpi-sin-docente').text(kpiSinDocente);
                }
            },
            columns: [{
                    data: null,
                    render: function(data, type, row, meta) {
                        return meta.row + 1; // número de iteración
                    }
                },
                {
                    data: "asignatura.asignatura",
                },
                {
                    data: "asignatura.tipo_calificacion",
                    render: function(data, type, row) {
                        const i = data === 'cualitativa' ? 'fa-comments' : 'fa-chart-column';
                        return `<span class="badge bg-info text-dark"><i class="fa-solid fa-duotone ${i} me-1"></i>${data.toUpperCase()}</span>`;
                    }
                },
                {
                    data: "asignatura.tipo_bloque",
                    render: function(data, type, row) {
                        const bg = data === 'curso' ? 'bg-primary' : 'bg-danger';
                        return `<span class="badge ${bg}">${data.toUpperCase()}</span>`;
                    }
                },
                {
                    data: "periodo.periodo",
                    render: function(data, type, row) {
                        return `<span class="badge bg-light text-dark">${data}</span>`;
                    }
                },
                {
                    data: "docente.persona.nombres_apellidos",
                    visible: AUTH_PERFIL !== 'DOCENTE',
                    render: function(data, type, row) {
                        return data ? `${data}` :
                            '<span class="text-danger"><i class="fa-duotone fa-triangle-exclamation"></i> Sin asignar</span>';
                    }
                },
                {
                    data: "periodo.gestion.anio",
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        const url_detalles = "{{ route('listas_asignaturas.detalles', ':id') }}"
                            .replace(':id', row.id_lista_asignatura);
                        const url_planilla =
                            "{{ route('listas_asignaturas.planilla_asistencia', ':id') }}"
                            .replace(':id', row.id_lista_asignatura);
                        let botones = `
                            <a class="btn btn-primary btn-sm" href="${url_detalles}" target="_blank" rel="noopener noreferrer"
                                data-bs-toggle="tooltip" title="Ver detalles de la lista">
                                <i class="fa-duotone fa-solid fa-list-check"></i>
                            </a>
                            <a class="btn btn-success btn-sm" href="${url_planilla}" target="_blank" rel="noopener noreferrer"
                                data-bs-toggle="tooltip" title="Ver planilla de asistencia">
                                <i class="fa-duotone fa-solid fa-table-list"></i>
                            </a>`;
                        if (PUEDE_EDITAR_DOCENTES) {
                            botones += `
                            <button type="button" class="btn btn-warning btn-sm btn-editar-docente"
                                data-id-docente="${row.id_docente || ''}"
                                data-id-lista="${row.id_lista_asignatura}"
                                data-bs-toggle="tooltip" title="Editar docente">
                                <i class="fa-duotone fa-solid fa-edit"></i>
                            </button>
                            `;
                        }

                        return `
                        <div class="btn-group" role="group">
                            ${botones}
                        </div>
                        `;
                    }
                }
            ],
            ...dtDefaults,
        }).buttons().container().appendTo('#dataTable-export-buttons-container');

        $("#btn-filtrar").on("click", function(e) {
            e.preventDefault();
            $("#dataTable").DataTable().ajax.reload();
        });

        // ─── Acciones de Lista Asignaturas (Modal Docente) ────────────────────────
        $(document).on('click', '.btn-editar-docente', function() {
            const idDocente = $(this).data('id-docente');
            const idLista = $(this).data('id-lista');
            $('#modal-formulario').data('id-lista', idLista);
            $('#docente').val(idDocente).trigger('change');
            $('#modal-formulario').modal('show');
        });

        $(document).on('click', '#btn-guardar-docente', function() {
            const btn = $(this);
            const idLista = $('#modal-formulario').data('id-lista');
            const idDocente = $('#docente').val();

            btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Guardando...');

            const url = "{{ route('listas_asignaturas.actualizar_docente', ':id') }}".replace(':id',
                idLista);

            $.ajax({
                url: url,
                type: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    docente: idDocente
                },
                success: function(response) {
                    Swal.fire({
                        theme: localStorage.getItem('theme') || 'dark',
                        title: 'Éxito',
                        html: response.message,
                        icon: 'success'
                    });
                    $('#modal-formulario').modal('hide');

                    const botonEdicion = $(
                        `#dataTable .btn-editar-docente[data-id-lista="${idLista}"]`);
                    const tabla = $('#dataTable').DataTable();
                    if (response.replicado) {
                        // Recarga los datos manteniendo la página y filtros actuales para reflejar el 2° y 3° trimestre
                        tabla.ajax.reload(null, false);
                    } else {
                        const fila = botonEdicion.closest('tr');
                        const rowData = tabla.row(fila).data();
                        rowData.id_docente = idDocente;
                        rowData.docente = response.nuevoDocente || null;
                        tabla.row(fila).data(rowData).invalidate().draw(false);
                    }
                },
                error: function(xhr) {
                    let respuesta = xhr.responseJSON || {
                        message: 'Error desconocido'
                    };
                    let htmlError = respuesta.errors ? Object.values(respuesta.errors)
                        .flat().join('<br>') : (respuesta.message || 'Error inesperado.');
                    Swal.fire({
                        theme: localStorage.getItem('theme') || 'dark',
                        title: 'Error',
                        html: htmlError,
                        icon: 'error'
                    });
                },
                complete: function() {
                    btn.prop('disabled', false).html(
                        '<i class="fa-solid fa-duotone fa-save me-1"></i>Guardar');
                }
            });
        });
    });
</script>
