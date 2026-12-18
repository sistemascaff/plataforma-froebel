<script>
    document.addEventListener('DOMContentLoaded', function() {
        // ID del docente (desde Blade en detalles, o vacío en el panel del docente autenticado)
        const idDocente = "{{ $docente->id_docente ?? '' }}";

        // Rutas base para reemplazar ID en JS
        const urlDetallesLista = "{{ route('listas_asignaturas.detalles', ':id') }}";
        const urlPlanillaAsistencia = "{{ route('listas_asignaturas.planilla_asistencia', ':id') }}";
        const urlAsistenciaCreate = "{{ route('estudiantes_asistencias.crear', ':id') }}";
        const urlAsistenciaUpdate = "{{ route('estudiantes_asistencias.editar', ':id') }}";

        const diasMapa = {
            1: 'LUNES',
            2: 'MARTES',
            3: 'MIÉRCOLES',
            4: 'JUEVES',
            5: 'VIERNES',
            6: 'SÁBADO'
        };

        // Construcción dinámica de la URL
        const urlHorario = new URL("{{ route('listas_asignaturas.horario_docente') }}", window.location.origin);
        if (idDocente) {
            urlHorario.searchParams.append('id_docente', idDocente);
        }

        fetch(urlHorario, {
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(res => {
                if (!res.success) {
                    document.getElementById('cargandoHorario').innerHTML =
                        `<p class="text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i>${res.message}</p>`;
                    return;
                }

                const data = res.data;
                const fechaHoy = res.fecha_hoy;
                const inicioSemana = res.fecha_inicio_semana;
                const esHorarioInvierno = Boolean(res.es_horario_invierno);

                // Helper para resolver horas efectivas (prioriza registro histórico si ya se tomó asistencia)
                const getHorasEfectivas = (horario, asistencia = null) => {
                    const usarInvierno = asistencia ?
                        Boolean(Number(asistencia.es_horario_invierno)) :
                        esHorarioInvierno;

                    return {
                        inicioRaw: (usarInvierno && horario.hora_inicio_invierno) ?
                            horario.hora_inicio_invierno :
                            horario.hora_inicio,
                        finRaw: (usarInvierno && horario.hora_fin_invierno) ?
                            horario.hora_fin_invierno :
                            horario.hora_fin,
                        usarInvierno
                    };
                };

                // Actualizar badges superiores
                const badgeInvierno = document.getElementById('horario-invierno-badge');
                if (badgeInvierno) {
                    badgeInvierno.classList.toggle('d-none', !esHorarioInvierno);
                }

                document.getElementById('periodo-actual-badge').innerHTML =
                    `<i class="fa-solid fa-duotone fa-info-circle me-1"></i>PERIODO ACTUAL: ${res.periodo_actual}`;
                document.getElementById('fecha-actual-badge').innerHTML =
                    `<i class="fa-duotone fa-calendar-day me-1"></i>${moment(fechaHoy).format('dddd DD/MM/YYYY').toUpperCase()}`;

                let horarioAgrupado = {
                    1: [],
                    2: [],
                    3: [],
                    4: [],
                    5: [],
                    6: []
                };

                data.forEach(lista => {
                    (lista.asignatura?.horarios_asignaturas || []).forEach(horario => {
                        const numDia = horario.pivot?.dia_semana;
                        if (numDia && horarioAgrupado[numDia]) {
                            const fechaDelDia = moment(inicioSemana).add(numDia - 1, 'days')
                                .format('YYYY-MM-DD');

                            const asistenciaDia = (lista.estudiantes_asistencias || [])
                                .find(a =>
                                    a.id_horario_asignatura == horario
                                    .id_horario_asignatura &&
                                    a.fecha === fechaDelDia
                                );

                            horarioAgrupado[numDia].push({
                                lista: lista,
                                horario: horario,
                                asistenciaDia: asistenciaDia,
                                fechaDelDia: fechaDelDia,
                                horas: getHorasEfectivas(horario, asistenciaDia)
                            });
                        }
                    });
                });

                // Ordenar cronológicamente por hora de inicio efectiva
                Object.keys(horarioAgrupado).forEach(dia => {
                    horarioAgrupado[dia].sort((a, b) =>
                        (a.horas.inicioRaw || '').localeCompare(b.horas.inicioRaw || '')
                    );
                });

                const hoyIdx = moment().isoWeekday();
                const diaActivo = (hoyIdx >= 1 && hoyIdx <= 6) ? hoyIdx : 1;
                const msgSinClases = idDocente ?
                    'No tiene clases asignadas este día.' :
                    'No tienes clases asignadas este día.';

                let tabsHtml = '';
                let contentHtml = '';

                Object.entries(diasMapa).forEach(([numDia, nombreDia]) => {
                    const esActivo = (numDia == diaActivo) ? 'active' : '';
                    const showActivo = (numDia == diaActivo) ? 'show active' : '';
                    const badgeHoy = (numDia == diaActivo) ?
                        ' <i class="fa-solid fa-circle text-success fs-8 ms-1"></i>' :
                        '';

                    tabsHtml += `<li class="nav-item" role="presentation">
                        <button class="nav-link ${esActivo} fw-bold" id="tab-dia-${numDia}" data-bs-toggle="tab" data-bs-target="#pane-dia-${numDia}" type="button" role="tab">${nombreDia}${badgeHoy}</button>
                    </li>`;

                    let filasHtml = '';
                    if (horarioAgrupado[numDia].length === 0) {
                        filasHtml = `
                            <tr>
                                <td colspan="5" class="text-center align-middle py-4 text-muted">
                                    <i class="fa-duotone fa-mug-hot fa-2x mb-2 text-secondary"></i>
                                    <div class="mt-1">${msgSinClases}</div>
                                </td>
                            </tr>`;
                    } else {
                        horarioAgrupado[numDia].forEach((item, index) => {
                            const horaInicio = moment(item.horas.inicioRaw, 'HH:mm:ss')
                                .format('HH:mm');
                            const horaFin = moment(item.horas.finRaw, 'HH:mm:ss').format(
                                'HH:mm');
                            const linkLista = urlDetallesLista.replace(':id', item.lista
                                .id_lista_asignatura);
                            const linkPlanilla = urlPlanillaAsistencia.replace(':id', item
                                .lista.id_lista_asignatura);

                            let btnAsistencia = '';
                            if (item.asistenciaDia) {
                                const linkAsistencia = urlAsistenciaUpdate.replace(':id',
                                    item.asistenciaDia.id_estudiante_asistencia);
                                btnAsistencia = `<a href="${linkAsistencia}" class="btn btn-sm btn-warning text-dark shadow-sm" title="Modificar Asistencia">
                                    <i class="fa-solid fa-duotone fa-edit me-1"></i>Ver/Editar Asistencia
                                </a>`;
                            } else {
                                const linkAsistencia = urlAsistenciaCreate.replace(':id',
                                    item.lista.id_lista_asignatura);
                                btnAsistencia = `<a href="${linkAsistencia}" class="btn btn-sm btn-success shadow-sm" title="Registrar Asistencia">
                                    <i class="fa-solid fa-duotone fa-plus me-1"></i>Tomar Asistencia
                                </a>`;
                            }

                            const dateStr = moment(item.fechaDelDia).format('DD/MM');
                            const rowClass = (numDia == diaActivo) ? 'table-primary' : '';

                            filasHtml += `<tr class="${rowClass}">
                                <td class="text-center align-middle">${index + 1}</td>
                                <td class="align-middle fw-bold">${item.horario.denominacion}</td>
                                <td class="text-center align-middle">
                                    ${horaInicio} - ${horaFin}<br>
                                    <span class="badge bg-primary">${dateStr}</span>
                                </td>
                                <td class="align-middle">
                                    <div class="fw-bold">${item.lista.asignatura.asignatura}</div>
                                    <span class="badge bg-${item.lista.asignatura.tipo_bloque === 'curso' ? 'primary' : 'danger'} mt-1">
                                        <i class="fa-duotone fa-cubes me-1"></i>Bloque ${item.lista.asignatura.tipo_bloque.toUpperCase()}
                                    </span>
                                </td>
                                <td class="text-center align-middle">
                                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                                        <a href="${linkLista}" class="btn btn-sm btn-primary shadow-sm" data-bs-toggle="tooltip" title="Ver detalles de la lista">
                                            <i class="fa-solid fa-duotone fa-list-check"></i>
                                        </a>
                                        <a href="${linkPlanilla}" class="btn btn-sm btn-success shadow-sm" data-bs-toggle="tooltip" title="Ver planilla de asistencia">
                                            <i class="fa-solid fa-duotone fa-table-list"></i>
                                        </a>
                                        ${btnAsistencia}
                                    </div>
                                </td>
                            </tr>`;
                        });
                    }

                    contentHtml += `<div class="tab-pane fade ${showActivo}" id="pane-dia-${numDia}" role="tabpanel" tabindex="0">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered table-striped w-100 mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width: 5%;">#</th>
                                        <th>Periodo</th>
                                        <th class="text-center">Horario</th>
                                        <th>Asignatura</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>${filasHtml}</tbody>
                            </table>
                        </div>
                    </div>`;
                });

                document.getElementById('tabsHorario').innerHTML = tabsHtml;
                document.getElementById('contenidoHorario').innerHTML = contentHtml;
            })
            .catch(error => {
                console.error("Error cargando el horario:", error);
                document.getElementById('cargandoHorario').innerHTML =
                    `<p class="text-danger"><i class="fa-solid fa-server me-1"></i>Error al comunicarse con el servidor.</p>`;
            });
    });
</script>
