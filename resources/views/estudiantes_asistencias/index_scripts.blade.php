<script>
    const AUTH_PERFIL = '{{ Auth::user()->persona?->tipo_perfil }}';
    const ES_ADMINISTRADOR = AUTH_PERFIL === 'ADMINISTRADOR';

    $(document).ready(function() {
        $('#filter_id_docente').select2({
            language: "es",
            dropdownCssClass: localStorage.getItem('theme') == 'dark' ? 'bg-dark text-white' : '',
            selectionCssClass: localStorage.getItem('theme') == 'dark' ? 'bg-dark text-white' : '',
            matcher: matchFlexible,
        });

        $('#filter_rango_fechas').on('change', function() {
            const selectedValue = $(this).val();
            if (selectedValue === 'personalizado') {
                $('#filter_fecha_inicio_container').removeClass('d-none');
                $('#filter_fecha_fin_container').removeClass('d-none');
            } else {
                $('#filter_fecha_inicio_container').addClass('d-none');
                $('#filter_fecha_fin_container').addClass('d-none');
            }
        });

        $("#dataTable").DataTable({
            processing: true,
            ajax: {
                url: "{{ route('estudiantes_asistencias.listar') }}",
                type: "GET",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: function(d) {
                    d.rango_fechas = $('#filter_rango_fechas').val();
                    d.id_nivel = $('#filter_id_nivel').val();
                    d.id_coordinacion = $('#filter_id_coordinacion').val();
                    d.id_docente = $('#filter_id_docente').val();
                    d.id_periodo = $('#filter_id_periodo').val();
                    d.es_horario_no_regular = $('#filter_es_horario_no_regular').val();
                    d.es_horario_invierno = $('#filter_es_horario_invierno').val();
                    if (d.rango_fechas === 'personalizado') {
                        d.fecha_inicio = $('#filter_fecha_inicio').val();
                        d.fecha_fin = $('#filter_fecha_fin').val();
                    }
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

                let kpiTotal = 0;
                let kpiSinNovedad = 0;
                let kpiOtros = 0;

                filteredData.forEach(row => {
                    kpiTotal++;

                    const totalEstudiantes = parseInt(row
                        .detalles_estudiantes_asistencias_count) || 0;
                    const presentes = parseInt(row.presentes_count) || 0;
                    const otros = parseInt(row.otros_count) || 0;

                    // Misma regla de negocio que tu rowCallback
                    if (totalEstudiantes > 0) {
                        if (totalEstudiantes === presentes) {
                            kpiSinNovedad++;
                        } else if (otros > 0) {
                            kpiOtros++;
                        }
                    }
                });

                // Actualización de contadores en el DOM
                $('#kpi-total').text(kpiTotal);
                $('#kpi-sin-novedad').text(kpiSinNovedad);
                $('#kpi-otros').text(kpiOtros);
            },
            rowCallback: function(row, data, index) {
                if (data.detalles_estudiantes_asistencias_count > 0) {
                    if (data.detalles_estudiantes_asistencias_count === data.presentes_count) {
                        $(row).addClass('table-success');
                    } else if (data.otros_count > 0) {
                        $(row).addClass('table-secondary');
                    }
                }
            },
            columns: [{
                    data: null,
                    className: "align-middle",
                    render: function(data, type, row, meta) {
                        return meta.row + 1; // número de iteración
                    }
                },
                {
                    data: "fecha",
                    className: "align-middle",
                    render: function(data, type, row) {
                        return data ? moment(data).format('DD/MM/YYYY') : '-';
                    }
                },
                {
                    data: "horario_asignatura",
                    className: "align-middle",
                    createdCell: function(td, cellData, rowData, row, col) {
                        if (rowData.es_horario_no_regular == 1 || rowData.es_horario_invierno == 1) {
                            $(td).addClass('table-info');
                        }
                    },
                    render: function(data, type, row, meta) {
                        if (!data) return '';

                        const esHorarioNoRegular = row.es_horario_no_regular == 1;
                        const esHorarioInvierno = row.es_horario_invierno == 1;

                        const horaInicio = (esHorarioInvierno && data.hora_inicio_invierno) ?
                            data.hora_inicio_invierno :
                            data.hora_inicio;
                        const horaFin = (esHorarioInvierno && data.hora_fin_invierno) ?
                            data.hora_fin_invierno :
                            data.hora_fin;

                        const textoHorario =
                        `${data.denominacion} (${horaInicio} - ${horaFin})`;

                        let badges = '';
                        if (esHorarioNoRegular) {
                            badges += `
                                <span class="badge bg-warning text-dark shadow-sm me-1">
                                    <i class="fa-solid fa-duotone fa-clock me-1"></i>No regular
                                </span>`;
                        }
                        if (esHorarioInvierno) {
                            badges += `
                                <span class="badge bg-info text-dark shadow-sm">
                                    <i class="fa-solid fa-duotone fa-snowflake me-1"></i>Invierno
                                </span>`;
                        }

                        if (badges) {
                            return `<b>${textoHorario}</b><div class="mt-1">${badges}</div>`;
                        }

                        return textoHorario;
                    }
                },
                {
                    data: "lista_asignatura.asignatura.asignatura",
                    className: "align-middle",
                },
                {
                    data: "lista_asignatura.docente.persona.nombres_apellidos",
                    className: "align-middle",
                    visible: AUTH_PERFIL !== 'DOCENTE',
                },
                {
                    data: "lista_asignatura.periodo",
                    className: "align-middle",
                    render: function(data, type, row, meta) {
                        return `${data.gestion.anio} <span class="badge bg-light text-dark border">${data.periodo}</span>`
                    }
                },
                {
                    data: "detalles_estudiantes_asistencias_count",
                    className: "text-center align-middle",
                    render: function(data, type, row, meta) {
                        return `<span class="badge bg-primary">${data}</span>` || 0;
                    }
                },
                {
                    data: "presentes_count",
                    className: "text-center align-middle",
                    render: function(data, type, row, meta) {
                        return data > 0 ?
                            `<span class="badge bg-success">${data}</span>` :
                            `<span class="text-muted">0</span>`;
                    }
                },
                {
                    data: "atrasos_count",
                    className: "text-center align-middle",
                    render: function(data, type, row, meta) {
                        return data > 0 ?
                            `<span class="badge bg-warning text-dark">${data}</span>` :
                            `<span class="text-muted">0</span>`;
                    }
                },
                {
                    data: "faltas_count",
                    className: "text-center align-middle",
                    render: function(data, type, row, meta) {
                        return data > 0 ?
                            `<span class="badge bg-danger">${data}</span>` :
                            `<span class="text-muted">0</span>`;
                    }
                },
                {
                    data: "licencias_count",
                    className: "text-center align-middle",
                    render: function(data, type, row, meta) {
                        return data > 0 ?
                            `<span class="badge bg-info">${data}</span>` :
                            `<span class="text-muted">0</span>`;
                    }
                },
                {
                    data: "permisos_count",
                    className: "text-center align-middle",
                    render: function(data, type, row, meta) {
                        return data > 0 ?
                            `<span class="badge bg-primary">${data}</span>` :
                            `<span class="text-muted">0</span>`;
                    }
                },
                {
                    data: "otros_count",
                    className: "text-center align-middle",
                    render: function(data, type, row, meta) {
                        if (data > 0) {
                            const motivo = row.justificacion_otros ?
                                ` title="${row.justificacion_otros}"` : '';
                            return `<span class="badge bg-secondary"${motivo}>${data}</span>`;
                        }
                        return `<span class="text-muted">0</span>`;
                    }
                },
                {
                    data: "suspendidos_count",
                    className: "text-center align-middle",
                    render: function(data, type, row, meta) {
                        return data > 0 ?
                            `<span class="badge bg-dark text-light border border-danger">${data}</span>` :
                            `<span class="text-muted">0</span>`;
                    }
                },
                {
                    data: "estado",
                    visible: false, //aún no se pueden eliminar asistencias
                    render: function(data, type, row) {
                        if (data == 1) {
                            return '<span class="badge bg-success">ACTIVO</span>';
                        } else if (data == 0) {
                            return '<span class="badge bg-secondary">ARCHIVADO</span>';
                        } else {
                            return '<span class="badge bg-warning">DESCONOCIDO</span>';
                        }
                    }
                },
                {
                    data: "fecha_registro",
                    visible: ES_ADMINISTRADOR,
                    render: function(data, type, row) {
                        return data ? moment(data).format('DD/MM/YYYY HH:mm:ss') : '';
                    }
                },
                {
                    data: "fecha_actualizacion",
                    visible: ES_ADMINISTRADOR,
                    render: function(data, type, row) {
                        return data ? moment(data).format('DD/MM/YYYY HH:mm:ss') : '';
                    }
                },
                {
                    data: "creado.correo",
                    visible: ES_ADMINISTRADOR,
                    render: function(data, type, row) {
                        return data || '-';
                    }
                },
                {
                    data: "modificado.correo",
                    visible: ES_ADMINISTRADOR,
                    render: function(data, type, row) {
                        return data || '-';
                    }
                },
                {
                    data: "ip",
                    visible: ES_ADMINISTRADOR,
                    render: function(data, type, row) {
                        return data || '-';
                    }
                },
                {
                    data: "dispositivo",
                    visible: ES_ADMINISTRADOR,
                    render: function(data, type, row) {
                        return data || '-';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: "text-center align-middle",
                    render: function(data, type, row) {
                        const url_detalles =
                            "{{ route('estudiantes_asistencias.detalles', ':id') }}"
                            .replace(':id', row.id_estudiante_asistencia);
                        const url_planilla =
                            "{{ route('listas_asignaturas.planilla_asistencia', ':id') }}"
                            .replace(':id', row.id_lista_asignatura);
                        return `
                        <div class="btn-group" role="group">
                            <a class="btn btn-primary btn-sm" href="${url_detalles}" target="_blank" rel="noopener noreferrer"
                                data-bs-toggle="tooltip" title="Ver detalles de la asistencia">
                                <i class="fa-duotone fa-solid fa-list-check"></i>
                            </a>
                            <a class="btn btn-success btn-sm" href="${url_planilla}" target="_blank" rel="noopener noreferrer"
                                data-bs-toggle="tooltip" title="Ver planilla de asistencia">
                                <i class="fa-duotone fa-solid fa-table-list"></i>
                            </a>
                        </div>`;
                    }
                }
            ],
            ...dtDefaults,
            // Ajustes específicos para ver todas las columnas sin que se colapse automáticamente por responsividad, que sobreescriben a la constante dtDefaults.
            responsive: false,
            lengthChange: true,
            autoWidth: false,
            scrollX: true,
        }).buttons().container().appendTo('#dataTable-export-buttons-container');

        vincularSwalCargandoDT($("#dataTable").DataTable());

        $("#btn-filtrar").on("click", function(e) {
            e.preventDefault();
            $("#dataTable").DataTable().ajax.reload();
        });
    });
</script>
