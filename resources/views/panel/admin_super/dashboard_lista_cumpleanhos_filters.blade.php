<div class="card shadow-sm mb-4">
    <div class="card-header p-3">
        <h5 class="fw-bold mb-0 text-primary">
            <i class="fa-duotone fa-filter me-1"></i>Filtros de Búsqueda
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <!-- Filtro Periodo -->
            <div class="col-md-2">
                <label for="filter_rango_fechas" class="form-label text-muted fw-bold">Rango de fechas:</label>
                <select class="form-select" id="filter_rango_fechas">
                    <option value="">Todo</option>
                    <option value="hoy">Hoy</option>
                    <option value="esta_semana" selected>Esta Semana</option>
                    <option value="este_mes">Este Mes</option>
                    <option value="personalizado">Personalizado</option>
                </select>
            </div>

            <!-- Filtros Personalizados -->
            <div class="col-md-2 d-none" id="filter_fecha_inicio_container">
                <label for="fecha_inicio" class="form-label text-muted fw-bold">Desde Fecha:</label>
                <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio"
                    min="{{ date('Y') }}-01-01" max="{{ date('Y') }}-12-31" value="{{ date('Y-m-d') }}">
            </div>

            <div class="col-md-2 d-none" id="filter_fecha_fin_container">
                <label for="fecha_fin" class="form-label text-muted fw-bold">Hasta Fecha:</label>
                <input type="date" class="form-control" id="fecha_fin" name="fecha_fin"
                    min="{{ date('Y') }}-01-01" max="{{ date('Y') }}-12-31" value="{{ date('Y-m-d') }}">
            </div>

            <!-- Filtro Perfil Existente -->
            <div class="col-md-2">
                <label for="filter_tipo_perfil" class="form-label text-muted fw-bold">Tipo de perfil:</label>
                <select class="form-select" id="filter_tipo_perfil">
                    <option value="">Todos</option>
                    <option value="DOCENTE">DOCENTE</option>
                    <option value="ESTUDIANTE">ESTUDIANTE</option>
                </select>
            </div>

            <!-- Switch Personal -->
            <div class="col-md-2">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="filter_solo_personal" role="switch" checked>
                    <label class="form-check-label fw-bold text-muted" for="filter_solo_personal">
                        Solo personal
                    </label>
                </div>
            </div>

            <div class="col-md-2">
                <button type="button" class="btn btn-primary w-100 shadow-sm" id="btn-filtrar">
                    <i class="fa-duotone fa-search me-1"></i>Filtrar
                </button>
            </div>
        </div>
    </div>
</div>
