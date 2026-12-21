<div class="card shadow-sm mb-4">
    <div class="card-header p-3">
        <h5 class="fw-bold mb-0 text-primary">
            <i class="fa-duotone fa-filter me-1"></i>Filtros de Búsqueda
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-2">
                <label for="filter_estado" class="form-label text-muted fw-bold">Estado:</label>
                <select class="form-select" id="filter_estado">
                    <option value="">Todos</option>
                    <option value="1" selected>Activo</option>
                    <option value="0">Archivado</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="filter_tipo_perfil" class="form-label text-muted fw-bold">Tipo de perfil:</label>
                <select class="form-select" id="filter_tipo_perfil">
                    <option value="">Todos</option>
                    @foreach ($tipos_perfil as $tipo_perfil)
                        <option value="{{ $tipo_perfil }}">{{ $tipo_perfil }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-primary w-100 shadow-sm" id="btn-filtrar">
                    <i class="fa-duotone fa-search me-1"></i>Filtrar
                </button>
            </div>
        </div>
    </div>
</div>
