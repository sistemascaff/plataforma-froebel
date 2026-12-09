<script>
    const AUTH_PERFIL = '{{ Auth::user()->persona?->tipo_perfil }}';
    const ES_ADMINISTRADOR = AUTH_PERFIL === 'ADMINISTRADOR';
    const ROLES_PERMITIDOS = ['DIRECTOR DE NIVEL', 'COORDINADOR'];
    const PUEDE_CREAR = ROLES_PERMITIDOS.includes(AUTH_PERFIL) || ES_ADMINISTRADOR;
    const PUEDE_EDITAR = ROLES_PERMITIDOS.includes(AUTH_PERFIL) || ES_ADMINISTRADOR;
    const PUEDE_ELIMINAR = ROLES_PERMITIDOS.includes(AUTH_PERFIL) || ES_ADMINISTRADOR;

    $(document).ready(function() {
        $('.select2').select2({
            width: '100%',
            language: "es",
            dropdownCssClass: localStorage.getItem('theme') == 'dark' ? 'bg-dark text-white' : '',
            selectionCssClass: localStorage.getItem('theme') == 'dark' ? 'bg-dark text-white' : '',
            dropdownParent: $('#modal-formulario'),
            matcher: matchFlexible,
        });

        $('#filter_id_docente, #filter_id_curso').select2({
            language: "es",
            dropdownCssClass: localStorage.getItem('theme') == 'dark' ? 'bg-dark text-white' : '',
            selectionCssClass: localStorage.getItem('theme') == 'dark' ? 'bg-dark text-white' : '',
            matcher: matchFlexible,
        });

        $("#dataTable").DataTable({
            processing: true,
            ajax: {
                url: "{{ route('asignaturas.listar') }}", // Ruta de Laravel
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
                    d.estado = $('#filter_estado').val();
                },
                error: function(xhr, error, thrown) {
                    console.error("Error al cargar los datos:", error);
                }
            },
            columns: [{
                    data: null,
                    render: function(data, type, row, meta) {
                        return meta.row + 1; // número de iteración
                    }
                },
                {
                    data: "asignatura",
                    render: function(data, type, row) {
                        const url_detalles = "{{ route('asignaturas.detalles', ':id') }}"
                            .replace(':id', row.id_asignatura);
                        return `
                            <a class="fw-semibold text-decoration-none" href="${url_detalles}">
                                ${data}
                            </a>`;
                    }
                },
                {
                    data: "tipo_calificacion",
                    render: function(data, type, row) {
                        const i = data === 'cualitativa' ? 'fa-comments' : 'fa-chart-column';
                        return `<span class="badge bg-info text-dark"><i class="fa-solid fa-duotone ${i} me-1"></i>${data.toUpperCase()}</span>`;
                    }
                },
                {
                    data: "tipo_bloque",
                    render: function(data, type, row) {
                        const bg = data === 'curso' ? 'bg-primary' : 'bg-danger';
                        return `<span class="badge ${bg}">${data.toUpperCase()}</span>`;
                    }
                },
                {
                    data: "curso.curso",
                    render: function(data, type, row) {
                        return data ? `<span class="badge bg-info text-dark">${data}</span>` :
                            row.tipo_bloque === 'curso' ?
                            '<span class="badge bg-danger">No asignado</span>' :
                            '<span class="badge bg-secondary">N/A</span>';
                    }
                },
                {
                    data: "materia",
                    render: function(data, type, row) {
                        return `<b>${data.abreviatura}</b> - ${data.materia}`;
                    }
                },
                {
                    data: "area",
                    render: function(data, type, row) {
                        return `<b>${data.abreviatura}</b> - ${data.area}`;
                    }
                },
                {
                    data: "aula.aula",
                },
                {
                    data: "nivel.nivel",
                },
                {
                    data: "coordinacion.coordinacion",
                },
                {
                    data: "horarios_asignaturas_count",
                    visible: ES_ADMINISTRADOR,
                },
                {
                    data: "estado",
                    visible: ES_ADMINISTRADOR,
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
                    data: "fecha_eliminacion",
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
                    data: "eliminado.correo",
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
                    render: function(data, type, row) {
                        const url_detalles = "{{ route('asignaturas.detalles', ':id') }}"
                            .replace(':id', row.id_asignatura);

                        // Inicializamos el contenedor de botones
                        let botones = `<div class="btn-group" role="group">`;

                        botones += `
                            <a class="btn btn-primary btn-sm" href="${url_detalles}" data-bs-toggle="tooltip" title="Detalles">
                                <i class="fa-duotone fa-solid fa-list me-1"></i>Ver detalles
                            </a>`;

                        if (PUEDE_EDITAR) {
                            botones += `
                                <button type="button" class="btn btn-warning btn-sm btn-editar" 
                                        data-id="${row.id_asignatura}" data-bs-toggle="tooltip" title="Editar">
                                    <i class="fa-duotone fa-solid fa-edit me-1"></i>Editar
                                </button>`;
                        }

                        if (PUEDE_CREAR) {
                            botones += `
                                <button type="button" class="btn btn-success btn-sm btn-clonar" 
                                        data-id="${row.id_asignatura}" data-bs-toggle="tooltip" title="Clonar propiedades">
                                    <i class="fa-duotone fa-solid fa-clone me-1"></i>Clonar
                                </button>`;
                        }

                        if (PUEDE_ELIMINAR) {
                            let colorBtn = row.estado == 1 ? 'danger' : 'success';
                            let iconBtn = row.estado == 1 ? 'off' : 'on';
                            let titleBtn = row.estado == 1 ? 'Archivar' : 'Desarchivar';

                            botones += `
                                <button type="button" class="btn btn-${colorBtn} btn-sm btn-cambiar-estado" 
                                        data-id="${row.id_asignatura}" data-estado="${row.estado}" data-nombre="${row.asignatura}" 
                                        data-bs-toggle="tooltip" title="${titleBtn}">
                                    <i class="fa-duotone fa-solid fa-toggle-${iconBtn} me-1"></i>${titleBtn}
                                </button>`;
                        }

                        botones += `</div>`;
                        return botones;
                    }
                }
            ],
            ...dtDefaults,
        }).buttons().container().appendTo('#dataTable-export-buttons-container');

        $("#btn-filtrar").on("click", function(e) {
            e.preventDefault();
            $("#dataTable").DataTable().ajax.reload();
        });

        $(document).on('click', '.btn-crear', function() {
            $('#form-crear-o-editar input[name="id_asignatura"]').val(0);
            $('#form-crear-o-editar input[name="asignatura"]').val('');
            $('#form-crear-o-editar select[name="tipo_calificacion"]').val('');
            $('#form-crear-o-editar select[name="tipo_bloque"]').val('');
            //se usa trigger('change') para que los select2 actualicen su valor, de normal no sería necesario.
            $('#form-crear-o-editar select[name="id_materia"]').val('').trigger('change');
            $('#form-crear-o-editar select[name="id_area"]').val('').trigger('change');
            $('#form-crear-o-editar select[name="id_aula"]').val('').trigger('change');
            $('#form-crear-o-editar select[name="id_nivel"]').val('').trigger('change');
            $('#form-crear-o-editar select[name="id_coordinacion"]').val('').trigger('change');
            $('#form-crear-o-editar select[name="id_curso"]').val('').trigger('change');

            const titleElement = document.getElementById('modal-formulario-titulo');
            titleElement.innerHTML = '<i class="fa-solid fa-duotone fa-plus"></i> CREAR ASIGNATURA';
            $('#modal-formulario').modal('show');
        });



        $(document).on('click', '.btn-editar', function() {
            const id = $(this).data('id');

            $.get("{{ route('asignaturas.index') . '/' }}" + id, function(asignatura) {
                $('#form-crear-o-editar input[name="id_asignatura"]').val(asignatura.data
                    .id_asignatura);
                $('#form-crear-o-editar input[name="asignatura"]').val(asignatura.data
                    .asignatura);
                $('#form-crear-o-editar select[name="tipo_calificacion"]').val(asignatura.data
                    .tipo_calificacion);
                $('#form-crear-o-editar select[name="tipo_bloque"]').val(asignatura.data
                    .tipo_bloque);
                //se usa trigger('change') para que los select2 actualicen su valor, de normal no sería necesario.
                $('#form-crear-o-editar select[name="id_materia"]').val(asignatura.data
                    .id_materia).trigger('change');
                $('#form-crear-o-editar select[name="id_area"]').val(asignatura.data.id_area)
                    .trigger('change');
                $('#form-crear-o-editar select[name="id_aula"]').val(asignatura.data.id_aula)
                    .trigger('change');
                $('#form-crear-o-editar select[name="id_nivel"]').val(asignatura.data.id_nivel)
                    .trigger('change');
                $('#form-crear-o-editar select[name="id_coordinacion"]').val(asignatura.data
                    .id_coordinacion).trigger('change');
                $('#form-crear-o-editar select[name="id_curso"]').val(asignatura.data.id_curso)
                    .trigger('change');

                const titleElement = document.getElementById('modal-formulario-titulo');
                titleElement.innerHTML =
                    '<i class="fa-solid fa-duotone fa-edit"></i> EDITAR ASIGNATURA';
                $('#modal-formulario').modal('show');
            });
        });

        $(document).on('click', '.btn-clonar', function() {
            const id = $(this).data('id');

            $.get("{{ route('asignaturas.index') . '/' }}" + id, function(asignatura) {
                $('#form-crear-o-editar input[name="id_asignatura"]').val(0);
                $('#form-crear-o-editar input[name="asignatura"]').val(asignatura.data
                    .asignatura);
                $('#form-crear-o-editar select[name="tipo_calificacion"]').val(asignatura.data
                    .tipo_calificacion);
                $('#form-crear-o-editar select[name="tipo_bloque"]').val(asignatura.data
                    .tipo_bloque);
                //se usa trigger('change') para que los select2 actualicen su valor, de normal no sería necesario.
                $('#form-crear-o-editar select[name="id_materia"]').val(asignatura.data
                    .id_materia).trigger('change');
                $('#form-crear-o-editar select[name="id_area"]').val(asignatura.data.id_area)
                    .trigger('change');
                $('#form-crear-o-editar select[name="id_aula"]').val(asignatura.data.id_aula)
                    .trigger('change');
                $('#form-crear-o-editar select[name="id_nivel"]').val(asignatura.data.id_nivel)
                    .trigger('change');
                $('#form-crear-o-editar select[name="id_coordinacion"]').val(asignatura.data
                    .id_coordinacion).trigger('change');
                $('#form-crear-o-editar select[name="id_curso"]').val(asignatura.data.id_curso)
                    .trigger('change');

                const titleElement = document.getElementById('modal-formulario-titulo');
                titleElement.innerHTML =
                    '<i class="fa-solid fa-duotone fa-plus"></i> CLONAR PROPIEDADES DE LA ASIGNATURA';
                $('#modal-formulario').modal('show');
            });
        });


        $(document).on('click', '#btn-guardar', function() {
            const btn = $(this);
            // Deshabilitar el botón para evitar múltiples clics y cambiar el texto
            btn.prop('disabled', true);
            btn.html('<i class="fa-solid fa-duotone fa-spinner fa-spin"></i> Guardando...');

            const id_asignatura = $('#form-crear-o-editar input[name="id_asignatura"]').val();
            const url = id_asignatura == 0 ?
                "{{ route('asignaturas.create') }}" // POST -> crear
                :
                "{{ route('asignaturas.update', ':id') }}"
                .replace(':id', id_asignatura); // PUT -> actualizar

            const type = id_asignatura == 0 ? 'POST' : 'PUT';

            $.ajax({
                url: url,
                type: type,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: $('#form-crear-o-editar').serialize(),
                success: function(response) {
                    Swal.fire({
                        theme: localStorage.getItem('theme') || 'dark',
                        title: 'Éxito',
                        text: response.message,
                        icon: 'success'
                    });
                    $('#modal-formulario').modal('hide');
                    $('#dataTable').DataTable().ajax.reload();
                    btn.prop('disabled', false);
                    btn.html('<i class="fa-solid fa-duotone fa-save me-1"></i>Guardar');
                },
                error: function(xhr) {
                    let respuesta = {};
                    try {
                        respuesta = JSON.parse(xhr.responseText);
                    } catch (e) {
                        respuesta = {
                            message: "Error desconocido"
                        };
                    }

                    let htmlError = "";

                    if (respuesta.errors) {
                        // Errores de validación (422)
                        htmlError = Object.values(respuesta.errors)
                            .flat()
                            .join("<br>");
                    } else if (respuesta.message) {
                        // Errores manuales (400, 403, 500...)
                        htmlError = respuesta.message;
                    } else {
                        htmlError = "Ocurrió un error inesperado.";
                    }
                    Swal.fire({
                        theme: localStorage.getItem('theme') || 'dark',
                        title: 'Error',
                        html: 'Ocurrió un error al intentar la acción: <br>' +
                            htmlError,
                        icon: 'error'
                    });
                    btn.prop('disabled', false);
                    btn.html('<i class="fa-solid fa-duotone fa-save me-1"></i>Guardar');
                }
            });
        });

        $(document).on('click', '.btn-cambiar-estado', function() {
            const id = $(this).data('id');
            const estadoActual = $(this).data('estado');
            const estadoNuevo = estadoActual == 1 ? 0 : 1;
            const nombre = $(this).data('nombre');
            const accion = estadoNuevo == 1 ? 'desarchivar' : 'archivar';

            Swal.fire({
                theme: localStorage.getItem('theme') || 'dark',
                title: `¡ATENCIÓN!`,
                html: `¿Estás seguro de <b>${accion}</b> la asignatura <span class="text-primary fw-bold">${nombre}</span>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Sí, ${accion}`,
                cancelButtonText: 'No, cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('asignaturas.index') . '/' }}" + id,
                        type: "PATCH",
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        data: {
                            id_asignatura: id
                        },
                        success: function(response) {
                            Swal.fire({
                                theme: localStorage.getItem('theme') ||
                                    'dark',
                                title: 'Actualizado',
                                text: response.message,
                                icon: 'success'
                            });
                            $('#dataTable').DataTable().ajax.reload();
                        },
                        error: function(xhr) {
                            let respuesta = {};
                            try {
                                respuesta = JSON.parse(xhr.responseText);
                            } catch (e) {
                                respuesta = {
                                    message: "Error desconocido"
                                };
                            }

                            let htmlError = "";

                            if (respuesta.errors) {
                                // Errores de validación (422)
                                htmlError = Object.values(respuesta.errors)
                                    .flat()
                                    .join("<br>");
                            } else if (respuesta.message) {
                                // Errores manuales (400, 403, 500...)
                                htmlError = respuesta.message;
                            } else {
                                htmlError = "Ocurrió un error inesperado.";
                            }
                            Swal.fire({
                                theme: localStorage.getItem('theme') ||
                                    'dark',
                                title: 'Error',
                                text: `No se pudo ${accion} la asignatura`,
                                icon: 'error'
                            });
                        }
                    });

                }
            });
        });

    });
</script>
