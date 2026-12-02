<script>
    $(document).ready(function() {
        $(".dataTable").DataTable({
            ...dtDefaults,
        });

        // Reajusta las cabeceras de DataTables al cambiar entre pestañas para evitar desalineaciones
        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
            $.fn.dataTable.tables({
                visible: true,
                api: true
            }).columns.adjust();
        });

        // ─── Promoción Anual de Estudiantes (solo ADMINISTRADOR) ────────────────
        $('#btn-promover-estudiantes').on('click', function() {
            const anioGestion = {{ $gestion->anio }};
            const theme = localStorage.getItem('theme') || 'light';

            Swal.fire({
                theme: theme,
                icon: 'warning',
                title: `Promoción Anual — Gestión ${anioGestion}`,
                html: `
                    <div class="text-start small">
                        <p class="mb-2">Esta operación <b>irreversible</b> realizará lo siguiente para <b>todos</b> los estudiantes (activos y archivados):</p>
                        <ul class="mb-3">
                            <li>Subirá de grado a cada estudiante conservando su paralelo.</li>
                            <li>Archivará como <b>EGRESADO</b> a los estudiantes del último grado.</li>
                            <li>Bloqueará permanentemente esta función para la gestión <b>${anioGestion}</b>.</li>
                        </ul>
                        <p class="mb-1 fw-bold">Ingrese su contraseña de administrador para confirmar:</p>
                    </div>
                `,
                input: 'password',
                inputPlaceholder: 'Contraseña actual',
                inputAttributes: {
                    autocapitalize: 'off',
                    autocorrect: 'off',
                    autocomplete: 'current-password'
                },
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa-solid fa-graduation-cap me-1"></i> Ejecutar promoción',
                cancelButtonText: 'Cancelar',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                preConfirm: (contrasenha) => {
                    if (!contrasenha || contrasenha.trim() === '') {
                        Swal.showValidationMessage(
                            'Debe ingresar su contraseña para continuar.');
                        return false;
                    }

                    return $.ajax({
                        url: "{{ route('gestiones.promover_estudiantes', $gestion->id_gestion) }}",
                        type: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr(
                                'content')
                        },
                        data: {
                            contrasenha: contrasenha
                        }
                    }).then(response => {
                        return response;
                    }).catch(xhr => {
                        const res = xhr.responseJSON || {};
                        const msg = res.errors ?
                            Object.values(res.errors).flat().join('<br>') :
                            (res.message || 'No se pudo completar la promoción.');
                        Swal.showValidationMessage(msg);
                    });
                }
            }).then((result) => {
                if (result.isConfirmed && result.value && result.value.success) {
                    const data = result.value.data;
                    const downloadUrl = result.value.download_url;

                    // Bloquear inmediatamente la interfaz y habilitar botón de descarga del log
                    $('#contenedor-promocion').html(`
                        <button type="button" class="btn btn-secondary shadow-sm" disabled>
                            <i class="fa-solid fa-duotone fa-lock me-1"></i>
                            Promoción realizada (${data.fecha})
                        </button>
                        <a href="${downloadUrl}" class="btn btn-outline-info shadow-sm">
                            <i class="fa-solid fa-duotone fa-file-lines me-1"></i>
                            Descargar Log (.txt)
                        </a>
                    `);

                    Swal.fire({
                        theme: theme,
                        icon: 'success',
                        title: '¡Promoción completada!',
                        html: `
                            <p class="mb-2">${result.value.message}</p>
                            <p class="small text-muted mb-0">Puedes descargar el registro detallado de todos los estudiantes promovidos ahora o cuando lo necesites desde esta misma pantalla.</p>
                        `,
                        showCancelButton: true,
                        confirmButtonColor: '#0dcaf0',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fa-solid fa-download me-1"></i> Descargar Log (.txt)',
                        cancelButtonText: 'Cerrar'
                    }).then((dlResult) => {
                        if (dlResult.isConfirmed) {
                            window.location.href = downloadUrl;
                        }
                    });
                }
            });
        });
    });
</script>
