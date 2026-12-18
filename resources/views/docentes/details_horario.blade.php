{{-- Tarjeta de Horario Semanal del Docente (Reutilizable en Dashboard y Detalles) --}}
<div class="card shadow-sm mb-4">
    <div class="card-header p-3">
        <div class="row align-items-center g-2">
            {{-- Título --}}
            <div class="col-12 col-md-auto me-md-auto text-center text-md-start">
                <h5 class="fw-bold mb-0 text-primary">
                    <i class="fa-duotone fa-calendar-week me-1"></i>{{ $titulo_horario ?? 'Horario Semanal' }}
                </h5>
            </div>

            {{-- Badges de Estado --}}
            <div class="col-12 col-md-auto">
                <div class="d-flex flex-wrap justify-content-center justify-content-md-end gap-2">
                    <span
                        class="badge bg-info-subtle text-info-emphasis border border-info text-nowrap px-2 py-1 shadow-sm fs-7 d-none"
                        id="horario-invierno-badge">
                        <i class="fa-solid fa-duotone fa-snowflake me-1"></i>HORARIO DE INVIERNO
                    </span>
                    <span class="badge bg-primary text-nowrap px-2 py-1 shadow-sm fs-7" id="periodo-actual-badge">
                        <i class="fa-solid fa-duotone fa-info-circle me-1"></i>Cargando...
                    </span>
                    <span class="badge bg-info text-dark text-nowrap px-2 py-1 shadow-sm fs-7" id="fecha-actual-badge">
                        <i class="fa-duotone fa-calendar-day me-1"></i>Cargando...
                    </span>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body">
        {{-- Pestañas (Nav Tabs) --}}
        <ul class="nav nav-tabs nav-tabs-custom" id="tabsHorario" role="tablist">
            <!-- Se renderiza por JS -->
        </ul>

        {{-- Contenido de las Pestañas --}}
        <div class="tab-content mt-4" id="contenidoHorario">
            <div class="text-center py-5" id="cargandoHorario">
                <i class="fa-solid fa-spinner fa-spin fa-2x text-primary"></i>
                <p class="mt-2 text-muted fw-bold">Cargando horario...</p>
            </div>
        </div>
    </div>
</div>
