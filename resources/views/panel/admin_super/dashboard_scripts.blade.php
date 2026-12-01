<style>

</style>

<script>
    $(document).ready(function() {
        const anioActual = moment().year();
        const fechaMinAnio = `${anioActual}-01-01`;
        const fechaMaxAnio = `${anioActual}-12-31`;
        let alertaCumpleHoyMostrada = false;

        // Toast reutilizable para feedback no intrusivo
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true,
            background: localStorage.getItem('theme') === 'dark' ? '#343a40' : '#fff',
            color: localStorage.getItem('theme') === 'dark' ? '#fff' : '#545454',
            didOpen: (toast) => {
                toast.onmouseenter = Swal.stopTimer;
                toast.onmouseleave = Swal.resumeTimer;
            }
        });

        // Asegura que los inputs tengan los límites del año actual
        $('#fecha_inicio, #fecha_fin').attr({
            min: fechaMinAnio,
            max: fechaMaxAnio
        });

        /**
         * Normaliza una fecha escrita manualmente para que pertenezca estrictamente al año actual
         */
        function normalizarFechaAlAnioActual($input) {
            const valor = $input.val();

            // Si quedó vacío o inválido, restauramos a hoy
            if (!valor) {
                $input.val(moment().format('YYYY-MM-DD'));
                return;
            }

            const partes = valor.split('-'); // [YYYY, MM, DD]
            const anioIngresado = parseInt(partes[0], 10);

            if (anioIngresado !== anioActual) {
                // Reconstruimos manteniendo mes y día, pero forzando el año actual
                // Si escribió 29 de febrero en año no bisiesto, moment lo ajusta al último día de febrero
                const mes = parseInt(partes[1], 10) - 1;
                const dia = parseInt(partes[2], 10);
                const diasEnMes = moment({
                    year: anioActual,
                    month: mes
                }).daysInMonth();
                const diaValido = Math.min(dia, diasEnMes);

                const fechaCorregida = moment({
                    year: anioActual,
                    month: mes,
                    day: diaValido
                }).format('YYYY-MM-DD');

                $input.val(fechaCorregida);

                Toast.fire({
                    icon: 'info',
                    title: 'Año ajustado',
                    text: `Las fechas personalizadas están limitadas a la gestión ${anioActual}.`
                });
            }
        }

        // Validar al salir o cambiar los inputs de fecha
        $('#fecha_inicio').on('change blur', function() {
            normalizarFechaAlAnioActual($(this));

            const inicioVal = $(this).val();
            const finVal = $('#fecha_fin').val();

            // Actualizamos el mínimo permitido en "Hasta Fecha"
            $('#fecha_fin').attr('min', inicioVal);

            if (finVal && moment(finVal).isBefore(inicioVal)) {
                $('#fecha_fin').val(inicioVal);
                Toast.fire({
                    icon: 'warning',
                    title: 'Rango ajustado',
                    text: 'La fecha "Hasta" no puede ser menor a la fecha "Desde".'
                });
            }
        });

        $('#fecha_fin').on('change blur', function() {
            normalizarFechaAlAnioActual($(this));

            const inicioVal = $('#fecha_inicio').val();
            const finVal = $(this).val();

            if (inicioVal && moment(finVal).isBefore(inicioVal)) {
                $(this).val(inicioVal);
                Toast.fire({
                    icon: 'warning',
                    title: 'Rango ajustado',
                    text: 'La fecha "Hasta" no puede ser menor a la fecha "Desde".'
                });
            }
        });

        // Mostrar / ocultar inputs personalizados (dispara change al inicio por si vuelve atrás el navegador)
        $('#filter_rango_fechas').on('change', function() {
            const esPersonalizado = $(this).val() === 'personalizado';
            $('#filter_fecha_inicio_container, #filter_fecha_fin_container').toggleClass('d-none', !
                esPersonalizado);
        }).trigger('change');

        const tablaCumpleanhos = $("#table-cumpleanhos").DataTable({
            processing: true,
            ajax: {
                url: "{{ route('personas.listar_cumpleanhos') }}",
                type: "GET",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: function(d) {
                    d.rango_fechas = $('#filter_rango_fechas').val();

                    if (d.rango_fechas === 'personalizado') {
                        // Garantizamos fechas válidas antes de enviar la petición
                        normalizarFechaAlAnioActual($('#fecha_inicio'));
                        normalizarFechaAlAnioActual($('#fecha_fin'));

                        d.fecha_inicio = $('#fecha_inicio').val();
                        d.fecha_fin = $('#fecha_fin').val();
                    }

                    d.tipo_perfil = $('#filter_tipo_perfil').val();
                    d.solo_personal = $('#filter_solo_personal').is(':checked') ? 1 : 0;
                },
                dataSrc: function(json) {
                    const registros = json.data || [];
                    const hoyMD = moment().format('MM-DD');

                    // Filtramos los que cumplen años hoy
                    const cumpleanherosHoy = registros.filter(item => {
                        return item.fecha_nacimiento && moment(item.fecha_nacimiento)
                            .format('MM-DD') === hoyMD;
                    });

                    // Mostrar el Swal solo la primera vez que se detectan cumpleañeros de hoy
                    if (cumpleanherosHoy.length > 0 && !alertaCumpleHoyMostrada) {
                        alertaCumpleHoyMostrada = true;

                        const listaHtml = cumpleanherosHoy.map(persona => {
                            const edad = anioActual - moment(persona.fecha_nacimiento)
                            .year();
                            const cursoInfo = persona.estudiante ?
                                ` <span class="badge bg-info text-dark">${persona.estudiante.curso.curso}</span>` :
                                '';

                            return `
                                <li class="list-group-item d-flex justify-content-between align-items-center text-start bg-transparent">
                                    <div>
                                        <span class="fw-bold d-block">${persona.nombres_apellidos}</span>
                                        <small class="text-muted">${persona.tipo_perfil}${cursoInfo}</small>
                                    </div>
                                    <span class="badge bg-success rounded-pill fs-6">${edad} años</span>
                                </li>
                            `;
                        }).join('');

                        Swal.fire({
                            theme: localStorage.getItem('theme') || 'dark',
                            title: '¡Cumpleaños de Hoy!',
                            icon: 'info',
                            html: `
                                <p class="mb-2">Las siguientes personas cumplen años el día de hoy:</p>
                                <ul class="list-group list-group-flush border rounded">
                                    ${listaHtml}
                                </ul>
                            `,
                            confirmButtonText: '<i class="fa-solid fa-duotone fa-birthday-cake fa-bounce me-1"></i>¡Genial!',
                            confirmButtonColor: '#198754'
                        });
                    }

                    return registros;
                },
                error: function(xhr, error, thrown) {
                    console.error("Error al cargar los datos:", error);
                    Toast.fire({
                        icon: 'error',
                        title: 'Error de carga',
                        text: xhr.responseJSON?.message ||
                            'No se pudieron obtener los registros.'
                    });
                }
            },
            createdRow: function(row, data) {
                if (data.fecha_nacimiento) {
                    const cumpleHoy = moment(data.fecha_nacimiento).format('MM-DD') === moment()
                        .format('MM-DD');
                    if (cumpleHoy) {
                        $(row).addClass('table-success');
                    }
                }
            },
            columns: [{
                    data: null,
                    className: "align-middle text-center",
                    render: function(data, type, row, meta) {
                        return meta.row + 1;
                    }
                },
                {
                    data: "nombres_apellidos",
                },
                {
                    data: "tipo_perfil",
                    className: "align-middle text-center",
                },
                {
                    data: "estudiante",
                    className: "align-middle text-center",
                    render: function(data) {
                        return data ?
                            `<span class="badge bg-info text-dark">${data.curso.curso}</span>` :
                            '<span class="badge bg-secondary">N/A</span>';
                    }
                },
                {
                    data: "fecha_nacimiento",
                    className: "align-middle text-center",
                    render: function(data) {
                        return data ? moment(data).format('DD/MM/YYYY') : '';
                    }
                },
                {
                    data: "fecha_nacimiento",
                    className: "align-middle text-center",
                    render: function(data) {
                        if (!data) return '';
                        const edadCumplir = anioActual - moment(data).year();
                        return `<span class="badge bg-primary fs-6 shadow-sm">${edadCumplir}</span>`;
                    }
                },
                {
                    data: "fecha_nacimiento",
                    className: "align-middle text-center",
                    render: function(data) {
                        if (!data) return '';

                        const hoy = moment().startOf('day');
                        const nacimiento = moment(data);

                        const cumpleEsteAnio = moment({
                            year: hoy.year(),
                            month: nacimiento.month(),
                            day: nacimiento.date()
                        }).startOf('day');

                        const diasDiferencia = cumpleEsteAnio.diff(hoy, 'days');

                        if (diasDiferencia === 0) {
                            return '<span class="badge bg-success fs-6 shadow-sm">Hoy</span>';
                        } else if (diasDiferencia > 0) {
                            const textoDias = diasDiferencia === 1 ? '1 día' :
                                `${diasDiferencia} días`;
                            return `<span class="badge bg-warning text-dark fs-6 shadow-sm">En ${textoDias}</span>`;
                        } else {
                            const absDias = Math.abs(diasDiferencia);
                            const textoDias = absDias === 1 ? '1 día' : `${absDias} días`;
                            return `<span class="badge bg-secondary fs-6 shadow-sm">Hace ${textoDias}</span>`;
                        }
                    }
                }
            ],
            ...dtDefaults,
        }).buttons();

        vincularSwalCargandoDT(tablaCumpleanhos);

        $("#btn-filtrar").on("click", function(e) {
            e.preventDefault();
            tablaCumpleanhos.ajax.reload();
        });
    });
</script>
