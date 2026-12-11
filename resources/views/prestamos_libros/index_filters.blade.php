<div class="card shadow-sm mb-4">
    <div class="card-header p-3">
        <h5 class="fw-bold mb-0 text-primary">
            <i class="fa-duotone fa-filter me-1"></i>Filtros de Búsqueda
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-2">
                <label for="filter_rango_fechas" class="form-label text-muted fw-bold">Rango de fechas:</label>
                <select class="form-select" id="filter_rango_fechas">
                    <option value="">Todo</option>
                    <option value="hoy">Hoy</option>
                    <option value="esta_semana">Esta Semana</option>
                    <option value="este_mes">Este Mes</option>
                    <option value="este_anio">Este Año</option>
                    <option value="personalizado" selected>Personalizado</option>
                </select>
            </div>
            {{-- Ultimos 30 días --}}
            <div class="col-md-2" id="filter_fecha_inicio_container">
                <label for="filter_fecha_inicio" class="form-label text-muted fw-bold">Fecha de inicio:</label>
                <input type="date" class="form-control" id="filter_fecha_inicio" value="{{ date('Y-m-d', strtotime('-3 months')) }}"> 
            </div>
            <div class="col-md-2" id="filter_fecha_fin_container">
                <label for="filter_fecha_fin" class="form-label text-muted fw-bold ">Fecha de fin:</label>
                <input type="date" class="form-control" id="filter_fecha_fin" value="{{ date('Y-m-d') }}">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-primary w-100 shadow-sm" id="btn-filtrar">
                    <i class="fa-duotone fa-search me-1"></i>Filtrar
                </button>
            </div>
        </div>
    </div>
</div>
