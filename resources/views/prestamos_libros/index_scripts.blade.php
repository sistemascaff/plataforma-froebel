<script>
    $(document).ready(function() {
        // 1. Control visual del filtro de rango de fechas
        $('#filter_rango_fechas').on('change', function() {
            const esPersonalizado = $(this).val() === 'personalizado';
            $('#filter_fecha_inicio_container, #filter_fecha_fin_container').toggleClass('d-none', !
                esPersonalizado);
        });

        // 2. Funciones auxiliares de renderizado (Separación de responsabilidades)
        const formatearFecha = (data, formato = 'DD/MM/YYYY HH:mm:ss') =>
            data ? moment(data).format(formato) : '';

        const renderizarLibros = (libros, estadoPrestamo) => {
            if (!Array.isArray(libros) || libros.length === 0) return '-';

            if (estadoPrestamo == 0) {
                return libros.map((libro, index) =>
                    `<small class="text-muted">${index + 1}.</small> ` +
                    `<span class="fw-bold text-danger"><i class="fa-solid fa-circle-xmark me-1"></i>(ANULADO)</span> ` +
                    `<code class="text-muted">${libro.codigo}</code> - ${libro.titulo}`
                ).join('<br>');
            }

            return libros.map((libro, index) => {
                let estadoTexto = '(DISPONIBLE)';
                let css = 'text-muted';

                if (libro.estado == 2 && libro.pivot?.fecha_retorno === null) {
                    estadoTexto = '(EN USO)';
                    css = 'text-primary fw-bold';
                } else if (libro.pivot?.fecha_retorno !== null) {
                    estadoTexto =
                        `(DEVUELTO EL ${moment(libro.pivot.fecha_retorno).format('DD/MM/YYYY HH:mm:ss')})`;
                    css = 'text-success opacity-75';
                }

                return `<small class="text-muted">${index + 1}.</small> ` +
                    `<span class="${css}">${estadoTexto}</span> ` +
                    `<code class="text-dark-aquamarine">${libro.codigo}</code> - ${libro.titulo}`;
            }).join('<br>');
        };

        const renderizarDiasRetraso = (libros, fechaDevolucionRaw, estadoPrestamo) => {
            if (!Array.isArray(libros) || libros.length === 0) return '-';
            if (estadoPrestamo == 0) return '<span class="text-muted small">N/A</span>';

            const fechaDevolucion = moment(fechaDevolucionRaw).startOf('day');
            const hoy = moment().startOf('day');

            return libros.map((libro, index) => {
                const fechaRetorno = libro.pivot?.fecha_retorno;
                let mensaje = '';
                let clase = '';

                if (!fechaRetorno) {
                    const diasAtraso = hoy.diff(fechaDevolucion, 'days');
                    if (diasAtraso > 0) {
                        mensaje = `${diasAtraso} días retraso`;
                        clase = 'text-danger fw-bold';
                    } else if (diasAtraso === 0) {
                        mensaje = 'Vence hoy';
                        clase = 'text-warning fw-bold';
                    } else {
                        mensaje = `${Math.abs(diasAtraso)} día(s) rest.`;
                        clase = 'text-primary';
                    }
                } else {
                    const diasAtraso = moment(fechaRetorno).startOf('day').diff(fechaDevolucion,
                        'days');
                    mensaje = diasAtraso > 0 ? `${diasAtraso} d. con retraso` : 'A tiempo';
                    clase = diasAtraso > 0 ? 'text-danger' : 'text-success';
                }

                return `<small class="text-muted">${index + 1}.</small> <span class="${clase}">${mensaje}</span>`;
            }).join('<br>');
        };

        // 3. Inicialización de DataTable
        const tablaPrestamosLibros = $("#dataTable").DataTable({
            processing: true,
            ajax: {
                url: "{{ route('prestamos_libros.listar') }}",
                type: "GET",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: function(d) {
                    d.rango_fechas = $('#filter_rango_fechas').val();
                    if (d.rango_fechas === 'personalizado') {
                        d.fecha_inicio = $('#filter_fecha_inicio').val();
                        d.fecha_fin = $('#filter_fecha_fin').val();
                    }
                },
                error: function(xhr, error, thrown) {
                    console.error("Error al cargar los datos:", error);
                    Swal.fire({
                        theme: localStorage.getItem('theme') || 'dark',
                        icon: 'error',
                        title: 'Error al cargar datos',
                        text: 'No se pudo obtener el listado de préstamos. Intente nuevamente.'
                    });
                }
            },
            drawCallback: function(settings) {
                const api = this.api();
                // Usa { search: 'applied' } para que las tarjetas reflejen también los filtros/búsquedas activos en la tabla
                const registros = api.rows({
                    search: 'applied'
                }).data().toArray();

                let completados = 0;
                let pendientes = 0;
                let anulados = 0;

                registros.forEach(row => {
                    if (!row) return;

                    if (row.estado == 0) {
                        anulados++;
                        return;
                    }

                    const libros = Array.isArray(row.libros) ? row.libros : [];
                    const todosDevueltos = libros.length === 0 || libros.every(
                        libro => libro?.pivot?.fecha_retorno !== null
                    );

                    if (todosDevueltos) {
                        completados++;
                    } else {
                        pendientes++;
                    }
                });

                $('#cantidad-prestamos-total').text(registros.length);
                $('#cantidad-prestamos-completados').text(completados);
                $('#cantidad-prestamos-pendientes').text(pendientes);
                $('#cantidad-prestamos-anulados').text(anulados);
            },
            columns: [{
                    data: "id_prestamo_libro",
                    render: data => `<b>${data}</b>`
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: (data, type, row) => {
                        const urlDetalles = "{{ route('prestamos_libros.detalles', ':id') }}"
                            .replace(':id', row.id_prestamo_libro);
                        const urlEditar = "{{ route('prestamos_libros.editar', ':id') }}"
                            .replace(':id', row.id_prestamo_libro);
                        const urlImprimir = "{{ route('prestamos_libros.imprimir', ':id') }}"
                            .replace(':id', row.id_prestamo_libro);

                        return `
                            <div class="btn-group shadow-sm" role="group">
                                <a class="btn btn-info btn-sm" href="${urlDetalles}" target="_blank" rel="noopener noreferrer" data-bs-toggle="tooltip" title="Ver detalles">
                                    <i class="fa-solid fa-duotone fa-eye"></i>
                                </a>
                                <a class="btn btn-warning btn-sm" href="${urlEditar}" target="_blank" rel="noopener noreferrer" data-bs-toggle="tooltip" title="Editar">
                                    <i class="fa-solid fa-duotone fa-pen-to-square"></i>
                                </a>
                                <a class="btn btn-primary btn-sm" href="${urlImprimir}" target="_blank" rel="noopener noreferrer" data-bs-toggle="tooltip" title="Imprimir comprobante">
                                    <i class="fa-solid fa-duotone fa-print"></i>
                                </a>
                            </div>`;
                    }
                },
                {
                    data: "persona",
                    width: '250px',
                    render: data => {
                        const nombre = data.tipo_perfil === 'ESTUDIANTE' ?
                            data.apellidos_nombres :
                            data.nombres_apellidos;
                        return `<b>${nombre}</b>`;
                    }
                },
                {
                    data: "persona.tipo_perfil",
                    render: data =>
                        `<span class="badge bg-secondary bg-opacity-10 text-muted">${data}</span>`
                },
                {
                    data: "curso",
                    render: data => data === 'N/A' ?
                        '<span class="badge bg-secondary">N/A</span>' :
                        `<b class="badge bg-info text-dark">${data}</b>`
                },
                {
                    data: "celular",
                    defaultContent: '-'
                },
                {
                    data: "libros",
                    width: '300px',
                    render: (data, type, row) => renderizarLibros(data, row.estado)
                },
                {
                    data: "fecha_devolucion",
                    render: data => formatearFecha(data, 'DD/MM/YYYY')
                },
                {
                    // Días de retraso calculados en base a la fecha de devolución y la fecha actual, considerando si los libros han sido devueltos o no
                    data: "libros",
                    width: '150px',
                    render: (data, type, row) => renderizarDiasRetraso(data, row.fecha_devolucion,
                        row.estado)
                },
                {
                    data: "estado",
                    render: data => {
                        if (data == 1) return '<span class="badge bg-success">ACTIVO</span>';
                        if (data == 0) return '<span class="badge bg-danger">ANULADO</span>';
                        return '<span class="badge bg-warning">DESCONOCIDO</span>';
                    }
                },
                {
                    data: "fecha_registro",
                    render: data => formatearFecha(data)
                },
                {
                    data: "fecha_actualizacion",
                    visible: false,
                    render: data => formatearFecha(data)
                },
                {
                    data: "fecha_eliminacion",
                    visible: false,
                    render: data => formatearFecha(data)
                },
                {
                    data: "creado.correo",
                    visible: false,
                    defaultContent: '-'
                },
                {
                    data: "modificado.correo",
                    visible: false,
                    defaultContent: '-'
                },
                {
                    data: "eliminado.correo",
                    visible: false,
                    defaultContent: '-'
                },
                {
                    data: "ip",
                    visible: false,
                    defaultContent: '-'
                },
                {
                    data: "dispositivo",
                    visible: false,
                    defaultContent: '-'
                }
            ],
            ...dtDefaults,
            // Ajustes específicos que sobreescriben a dtDefaults para scroll horizontal sin colapso responsivo
            pageLength: 25,
            responsive: false,
            lengthChange: true,
            autoWidth: false,
            scrollX: true
        });

        tablaPrestamosLibros.buttons().container().appendTo('#dataTable-export-buttons-container');
        vincularSwalCargandoDT(tablaPrestamosLibros);

        // 4. Evento del botón Filtrar
        $("#btn-filtrar").on("click", function(e) {
            e.preventDefault();
            const rangoFechas = $('#filter_rango_fechas').val();

            if (rangoFechas === "") {
                Swal.fire({
                    theme: localStorage.getItem('theme') || 'dark',
                    title: '¿Desea continuar con la búsqueda?',
                    html: `
                        <div class="text-start">
                            <p class="mb-2">
                                La opción <b class="text-primary">Todo</b> realizará una búsqueda de <b>todos los registros disponibles</b>, sin aplicar restricciones de fechas.
                            </p>
                            <div class="alert alert-warning d-flex align-items-start gap-2 mb-0 py-2 px-3 shadow-sm" role="alert">
                                <i class="fa-solid fa-duotone fa-gauge-high text-warning-emphasis fs-5 mt-1"></i>
                                <small class="lh-sm">
                                    Debido a la cantidad de información que se debe procesar, esta consulta podría <b>tardar más de lo habitual</b> y afectar temporalmente el rendimiento del sistema.
                                </small>
                            </div>
                        </div>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, continuar',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        tablaPrestamosLibros.ajax.reload();
                    }
                });
            } else {
                tablaPrestamosLibros.ajax.reload();
            }
        });
    });
</script>
