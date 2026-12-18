<script>
    const AUTH_PERFIL = '{{ Auth::user()->persona?->tipo_perfil }}';
    const ES_ADMINISTRADOR = AUTH_PERFIL === 'ADMINISTRADOR';
    $(document).ready(function() {
        $("#dataTable").DataTable({
            processing: true,
            ajax: {
                url: "{{ route('horarios_asignaturas.listar') }}", // Ruta de Laravel
                type: "GET",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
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
                    data: "denominacion",
                },
                {
                    data: "hora_inicio",
                    render: function(data, type, row) {
                        return data.substring(0, 5);
                    }
                },
                {
                    data: "hora_fin",
                    render: function(data, type, row) {
                        return data.substring(0, 5);
                    }
                },
                {
                    data: "hora_inicio_invierno",
                    render: function(data, type, row) {
                        return data.substring(0, 5);
                    }
                },
                {
                    data: "hora_fin_invierno",
                    render: function(data, type, row) {
                        return data.substring(0, 5);
                    }
                },
                {
                    data: "nivel.nivel",
                },
                {
                    data: "gestion.anio",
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
                        const url_detalles =
                            "{{ route('horarios_asignaturas.detalles', ':id') }}"
                            .replace(':id', row.id_horario_asignatura);

                        return `
                            <div class="btn-group" role="group">
                                <a class="btn btn-info btn-sm" href="${url_detalles}" target="_blank" rel="noopener noreferrer"
                                    data-bs-toggle="tooltip" title="Detalles">
                                    <i class="fa-duotone fa-solid fa-eye"></i>
                                </a>
                                <button type="button" class="btn btn-warning btn-sm btn-editar" 
                                        data-id="${row.id_horario_asignatura}" data-bs-toggle="tooltip" title="Editar">
                                    <i class="fa-duotone fa-solid fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-success btn-sm btn-clonar" 
                                        data-id="${row.id_horario_asignatura}" data-bs-toggle="tooltip" title="Clonar">
                                    <i class="fa-duotone fa-solid fa-clone"></i>
                                </button>
                                <button type="button" class="btn btn-${row.estado == 1 ? 'danger' : 'success'} btn-sm btn-cambiar-estado" 
                                        data-id="${row.id_horario_asignatura}" data-estado="${row.estado}" data-nombre="${row.denominacion}" 
                                        data-bs-toggle="tooltip" title="${row.estado == 1 ? 'Deshabilitar' : 'Habilitar'}">
                                    <i class="fa-duotone fa-solid fa-toggle-${row.estado == 1 ? 'off' : 'on'}"></i>
                                </button>
                            </div>`;
                    }
                }
            ],
            ...dtDefaults,
        }).buttons().container().appendTo('#dataTable-export-buttons-container');

        $(document).on('click', '.btn-crear', function() {
            $('#form-crear-o-editar input[name="id_horario_asignatura"]').val(0);
            $('#form-crear-o-editar input[name="denominacion"]').val('');
            $('#form-crear-o-editar input[name="hora_inicio"]').val('');
            $('#form-crear-o-editar input[name="hora_fin"]').val('');
            $('#form-crear-o-editar input[name="hora_inicio_invierno"]').val('');
            $('#form-crear-o-editar input[name="hora_fin_invierno"]').val('');
            $('#form-crear-o-editar select[name="id_nivel"]').val('');
            $('#form-crear-o-editar select[name="id_gestion"]').val('');

            const titleElement = document.getElementById('modal-formulario-titulo');
            titleElement.innerHTML =
                '<i class="fa-solid fa-duotone fa-plus"></i> CREAR HORARIO DE ASIGNATURAS';
            $('#modal-formulario').modal('show');
        });

        $(document).on('click', '.btn-clonar', function() {
            const id = $(this).data('id');

            $.get("{{ route('horarios_asignaturas.index') . '/' }}" + id, function(horario_asignatura) {
                $('#form-crear-o-editar input[name="id_horario_asignatura"]').val(0);
                $('#form-crear-o-editar input[name="denominacion"]').val(horario_asignatura.data.denominacion);
                
                //retornar en formato HH:mm
                $('#form-crear-o-editar input[name="hora_inicio"]').val(horario_asignatura.data.hora_inicio.substring(0, 5));
                $('#form-crear-o-editar input[name="hora_fin"]').val(horario_asignatura.data.hora_fin.substring(0, 5));
                $('#form-crear-o-editar input[name="hora_inicio_invierno"]').val(horario_asignatura.data.hora_inicio_invierno.substring(0, 5));
                $('#form-crear-o-editar input[name="hora_fin_invierno"]').val(horario_asignatura.data.hora_fin_invierno.substring(0, 5));
                $('#form-crear-o-editar select[name="id_nivel"]').val(horario_asignatura.data.id_nivel);
                $('#form-crear-o-editar select[name="id_gestion"]').val(horario_asignatura.data.id_gestion);
                
                const titleElement = document.getElementById('modal-formulario-titulo');
                titleElement.innerHTML =
                    '<i class="fa-solid fa-duotone fa-clone"></i> CLONAR HORARIO DE ASIGNATURAS';
                $('#modal-formulario').modal('show');
            });
        });

        $(document).on('click', '.btn-editar', function() {
            const id = $(this).data('id');

            $.get("{{ route('horarios_asignaturas.index') . '/' }}" + id, function(horario_asignatura) {
                $('#form-crear-o-editar input[name="id_horario_asignatura"]').val(
                    horario_asignatura.data.id_horario_asignatura);
                $('#form-crear-o-editar input[name="denominacion"]').val(horario_asignatura.data.denominacion);
                
                //retornar en formato HH:mm
                $('#form-crear-o-editar input[name="hora_inicio"]').val(horario_asignatura.data.hora_inicio.substring(0, 5));
                $('#form-crear-o-editar input[name="hora_fin"]').val(horario_asignatura.data.hora_fin.substring(0, 5));
                $('#form-crear-o-editar input[name="hora_inicio_invierno"]').val(horario_asignatura.data.hora_inicio_invierno.substring(0, 5));
                $('#form-crear-o-editar input[name="hora_fin_invierno"]').val(horario_asignatura.data.hora_fin_invierno.substring(0, 5));
                $('#form-crear-o-editar select[name="id_nivel"]').val(horario_asignatura.data.id_nivel);
                $('#form-crear-o-editar select[name="id_gestion"]').val(horario_asignatura.data.id_gestion);
                
                const titleElement = document.getElementById('modal-formulario-titulo');
                titleElement.innerHTML =
                    '<i class="fa-solid fa-duotone fa-edit"></i> EDITAR HORARIO DE ASIGNATURAS';
                $('#modal-formulario').modal('show');
            });
        });


        $(document).on('click', '#btn-guardar', function() {
            const btn = $(this);
            // Deshabilitar el botón para evitar múltiples clics y cambiar el texto
            btn.prop('disabled', true);
            btn.html('<i class="fa-solid fa-duotone fa-spinner fa-spin"></i> Guardando...');

            const id_horario_asignatura = $('#form-crear-o-editar input[name="id_horario_asignatura"]')
                .val();
            const url = id_horario_asignatura == 0 ?
                "{{ route('horarios_asignaturas.create') }}" // POST -> crear
                :
                "{{ route('horarios_asignaturas.update', ':id') }}"
                .replace(':id', id_horario_asignatura); // PUT -> actualizar

            const type = id_horario_asignatura == 0 ? 'POST' : 'PUT';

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
                html: `¿Estás seguro de <b>${accion}</b> el horario de asignaturas <span class="text-primary fw-bold">${nombre}</span>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Sí, ${accion}`,
                cancelButtonText: 'No, cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('horarios_asignaturas.index') . '/' }}" + id,
                        type: "PATCH",
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        data: {
                            id_horario_asignatura: id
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
                                text: `No se pudo ${accion} el horario de asignaturas`,
                                icon: 'error'
                            });
                        }
                    });

                }
            });
        });

    });
</script>
