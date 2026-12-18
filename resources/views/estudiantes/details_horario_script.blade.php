<script>
    document.addEventListener('DOMContentLoaded', function() {
        // ID del estudiante (desde Blade en vista de detalles, o vacío en el futuro panel del estudiante)
        const idEstudiante = "{{ $estudiante->id_estudiante ?? '' }}";

        const diasMapa = {
            1: 'LUNES',
            2: 'MARTES',
            3: 'MIÉRCOLES',
            4: 'JUEVES',
            5: 'VIERNES',
            6: 'SÁBADO'
        };

        const urlHorario = new URL("{{ route('listas_asignaturas.horario_estudiante') }}", window.location
            .origin);
        if (idEstudiante) {
            urlHorario.searchParams.append('id_estudiante', idEstudiante);
        }

        fetch(urlHorario, {
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(res => {
                const cargandoEl = document.getElementById('cargandoHorarioEstudiante');
                if (!res.success) {
                    cargandoEl.innerHTML =
                        `<p class="text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> ${res.message}</p>`;
                    return;
                }

                const data = res.data;
                const fechaHoy = res.fecha_hoy;
                const inicioSemana = res.fecha_inicio_semana;
                const esHorarioInvierno = Boolean(res.es_horario_invierno);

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
                const badgeInvierno = document.getElementById('horario-invierno-est-badge');
                if (badgeInvierno) {
                    badgeInvierno.classList.toggle('d-none', !esHorarioInvierno);
                }

                document.getElementById('periodo-actual-badge').innerHTML =
                    `<i class="fa-solid fa-duotone fa-layer-group me-1"></i>PERIODO ACTUAL: ${res.periodo_actual}`;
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
                    const horarios = lista.asignatura?.horarios_asignaturas || [];

                    horarios.forEach(horario => {
                        const numDia = horario.pivot ? horario.pivot.dia_semana : null;
                        if (numDia && horarioAgrupado[numDia]) {
                            const fechaDelDia = moment(inicioSemana).add(numDia - 1, 'days')
                                .format('YYYY-MM-DD');

                            const asistenciaClase = (lista.estudiantes_asistencias || [])
                                .find(a =>
                                    a.id_horario_asignatura == horario
                                    .id_horario_asignatura &&
                                    a.fecha === fechaDelDia
                                );

                            let detalleAsistencia = null;
                            if (asistenciaClase && asistenciaClase
                                .detalles_estudiantes_asistencias) {
                                detalleAsistencia = asistenciaClase
                                    .detalles_estudiantes_asistencias.find(d =>
                                        d.id_estudiante == (idEstudiante || d.id_estudiante)
                                    );
                            }

                            horarioAgrupado[numDia].push({
                                lista: lista,
                                horario: horario,
                                asistenciaClase: asistenciaClase,
                                detalleAsistencia: detalleAsistencia,
                                fechaDelDia: fechaDelDia,
                                horas: getHorasEfectivas(horario, asistenciaClase)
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
                const msgSinClases = idEstudiante ?
                    'No tiene clases asignadas este día.' :
                    'No tienes clases asignadas este día.';
                const colAsistenciaTitulo = idEstudiante ? 'Asistencia' : 'Mi Asistencia';

                let tabsHtml = '';
                let contentHtml = '';

                Object.entries(diasMapa).forEach(([numDia, nombreDia]) => {
                    const esActivo = (numDia == diaActivo) ? 'active' : '';
                    const showActivo = (numDia == diaActivo) ? 'show active' : '';
                    const badgeHoy = (numDia == diaActivo) ?
                        ' <i class="fa-solid fa-circle text-success fs-8 ms-1"></i>' :
                        '';

                    tabsHtml += `
                    <li class="nav-item" role="presentation">
                        <button class="nav-link ${esActivo} fw-bold" id="tab-est-dia-${numDia}" data-bs-toggle="tab" data-bs-target="#pane-est-dia-${numDia}" type="button" role="tab">
                            ${nombreDia}${badgeHoy}
                        </button>
                    </li>`;

                    let filasHtml = '';
                    if (horarioAgrupado[numDia].length === 0) {
                        filasHtml = `
                        <tr>
                            <td colspan="6" class="text-center align-middle py-4 text-muted">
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
                            const dateStr = moment(item.fechaDelDia).format('DD/MM');
                            const rowClass = (numDia == diaActivo) ? 'table-primary' : '';

                            const nombreDocente = item.lista.docente?.persona ?
                                `${item.lista.docente.persona.nombres_apellidos}` :
                                '<span class="text-muted">Docente no asignado</span>';
                            const aula = item.lista.asignatura?.aula?.aula ?
                                `<span class="badge bg-light text-dark border ms-1"><i class="fa-duotone fa-door-open me-1"></i>${item.lista.asignatura.aula.aula}</span>` :
                                '';

                            let estadoAsistenciaHtml = '';
                            if (!item.asistenciaClase) {
                                estadoAsistenciaHtml =
                                    `<span class="badge bg-secondary-subtle text-muted border px-2 py-1"><i class="fa-duotone fa-clock me-1"></i>Sin registrar</span>`;
                            } else if (!item.detalleAsistencia) {
                                estadoAsistenciaHtml =
                                    `<span class="badge bg-light text-dark border px-2 py-1">No evaluado</span>`;
                            } else {
                                const tipo = item.detalleAsistencia.tipo;
                                const tiempoAtraso = item.detalleAsistencia.tiempo_atraso;

                                switch (tipo) {
                                    case 'PRESENTE':
                                        estadoAsistenciaHtml =
                                            `<span class="badge bg-success">
                                                <i class="fa fa-solid fa-duotone fa-check-circle me-1"></i>${tipo}
                                            </span>`;
                                        break;
                                    case 'ATRASO':
                                        const txtMin = tiempoAtraso ?
                                            `(${tiempoAtraso} min)` : '';
                                        estadoAsistenciaHtml =
                                            `<span class="badge bg-warning text-dark">
                                                <i class="fa fa-solid fa-duotone fa-hourglass-half me-1"></i>${tipo} ${txtMin}
                                            </span>`;
                                        break;
                                    case 'FALTA':
                                        estadoAsistenciaHtml =
                                            `<span class="badge bg-danger">
                                                <i class="fa fa-solid fa-duotone fa-times-circle me-1"></i>${tipo}
                                            </span>`;
                                        break;
                                    case 'LICENCIA':
                                        estadoAsistenciaHtml =
                                            `<span class="badge bg-info text-dark">
                                                <i class="fa fa-solid fa-duotone fa-file-medical me-1"></i>${tipo}
                                            </span>`;
                                        break;
                                    case 'PERMISO':
                                        estadoAsistenciaHtml =
                                            `<span class="badge bg-primary">
                                                <i class="fa fa-solid fa-duotone fa-file-signature me-1"></i>${tipo}
                                            </span>`;
                                        break;
                                    case 'OTROS':
                                        estadoAsistenciaHtml =
                                            `<span class="badge bg-secondary">
                                                <i class="fa-duotone fa-calendar-star me-1"></i>${tipo}
                                            </span>`;
                                        break;
                                    case 'SUSPENDIDO':
                                        estadoAsistenciaHtml =
                                            `<span class="badge bg-dark text-light border border-danger">
                                                <i class="fa-duotone fa-user-slash me-1"></i>${tipo}
                                            </span>`;
                                        break;
                                    default:
                                        estadoAsistenciaHtml =
                                            `<span class="badge bg-secondary">
                                                <i class="fa fa-solid fa-duotone fa-question-circle me-1"></i>${tipo}
                                            </span>`;
                                }
                            }

                            filasHtml += `
                            <tr class="${rowClass}">
                                <td class="text-center align-middle">${index + 1}</td>
                                <td class="align-middle fw-bold">${item.horario.denominacion}</td>
                                <td class="text-center align-middle">
                                    ${horaInicio} - ${horaFin}<br>
                                    <span class="badge bg-primary mt-1">${dateStr}</span>
                                </td>
                                <td class="align-middle">
                                    <div class="fw-bold">${item.lista.asignatura.asignatura} ${aula}</div>
                                    <span class="badge bg-${item.lista.asignatura.tipo_bloque === 'curso' ? 'primary' : 'danger'} mt-1">
                                        <i class="fa-duotone fa-cubes me-1"></i>Bloque ${item.lista.asignatura.tipo_bloque.toUpperCase()}
                                    </span>
                                </td>
                                <td class="align-middle">
                                    ${nombreDocente}
                                </td>
                                <td class="text-center align-middle">
                                    ${estadoAsistenciaHtml}
                                </td>
                            </tr>`;
                        });
                    }

                    contentHtml += `
                    <div class="tab-pane fade ${showActivo}" id="pane-est-dia-${numDia}" role="tabpanel" tabindex="0">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered table-striped w-100 mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width: 5%;">#</th>
                                        <th>Periodo</th>
                                        <th class="text-center">Horario</th>
                                        <th>Asignatura</th>
                                        <th>Docente</th>
                                        <th class="text-center">${colAsistenciaTitulo}</th>
                                    </tr>
                                </thead>
                                <tbody>${filasHtml}</tbody>
                            </table>
                        </div>
                    </div>`;
                });

                document.getElementById('tabsHorarioEstudiante').innerHTML = tabsHtml;
                document.getElementById('contenidoHorarioEstudiante').innerHTML = contentHtml;
            })
            .catch(error => {
                console.error("Error cargando el horario del estudiante:", error);
                document.getElementById('cargandoHorarioEstudiante').innerHTML =
                    `<p class="text-danger"><i class="fa-solid fa-server me-1"></i>Error al comunicarse con el servidor.</p>`;
            });
    });
</script>
