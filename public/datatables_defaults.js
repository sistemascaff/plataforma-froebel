const dtLanguage = {
    language: {
        "decimal": "",
        "emptyTable": "No hay datos disponibles en la tabla",
        "info": "Mostrando _START_ a _END_ de _TOTAL_ entradas",
        "infoEmpty": "Mostrando 0 a 0 de 0 entradas",
        "infoFiltered": "(filtrado de _MAX_ entradas totales)",
        "infoPostFix": "",
        "thousands": ",",
        "lengthMenu": "Mostrar _MENU_ entradas",
        "lengthLabels": {
            '-1': 'Todo'
        },
        "loadingRecords": "Cargando...",
        "processing": "Procesando...",
        "search": "<i class=\"fa-duotone fa-solid fa-search\"></i> Buscar:",
        "zeroRecords": "No se encontraron registros coincidentes",
        "paginate": {
            "first": "Primero",
            "last": "Último",
            "next": "Siguiente",
            "previous": "Anterior"
        },
        "aria": {
            "sortAscending": ": activar para ordenar la columna ascendente",
            "sortDescending": ": activar para ordenar la columna descendente"
        },
        "buttons": {
            "copy": "<i class=\"fa-duotone fa-solid fa-copy\"></i> Copiar",
            "colvis": "<i class=\"fa-duotone fa-solid fa-eye\"></i> Visibilidad de columnas",
            "collection": "Colección",
            "colvisRestore": "Restaurar visibilidad",
            "copyKeys": "Presione ctrl o ⌘ + C para copiar los datos de la tabla al portapapeles del sistema. <br \/> <br \/> Para cancelar, haga clic en este mensaje o presione escape.",
            "copySuccess": {
                "1": "Copiada 1 fila al portapapeles",
                "_": "Copiadas %ds filas al portapapeles"
            },
            "copyTitle": "Copiar al portapapeles",
            "csv": "<i class=\"fa-duotone fa-solid fa-file-csv\"></i> CSV",
            "excel": "<i class=\"fa-duotone fa-solid fa-file-excel\"></i> Excel",
            "pageLength": {
                "-1": "Mostrar todas las filas",
                "_": "Mostrar %d filas"
            },
            "pdf": "<i class=\"fa-duotone fa-solid fa-file-pdf\"></i> PDF",
            "print": "<i class=\"fa-duotone fa-solid fa-file-print\"></i> Imprimir",
            "renameState": "Renombrar",
            "updateState": "Actualizar",
            "createState": "Crear Estado",
            "removeAllStates": "Remover Estados",
            "removeState": "Remover",
            "savedStates": "Estados Guardados",
            "stateRestore": "Estado %d"
        },
        "searchBuilder": {
            "add": "Agregar condición",
            "button": {
                "0": "<i class=\"fa-duotone fa-solid fa-filter\"></i> Constructor de búsqueda",
                "_": "<i class=\"fa-duotone fa-solid fa-filter\"></i> Constructor de búsqueda (%d)"
            },
            "clearAll": "Limpiar todo",
            "condition": "Condición",
            "conditions": {
                "date": { "after": "Después", "before": "Antes", "between": "Entre", "empty": "Vacío", "equals": "Igual a", "notBetween": "No entre", "notEmpty": "No vacío", "not": "Diferente de" },
                "number": { "between": "Entre", "empty": "Vacío", "equals": "Igual a", "gt": "Mayor a", "gte": "Mayor o igual a", "lt": "Menor que", "lte": "Menor o igual a", "notBetween": "No entre", "notEmpty": "No vacío", "not": "Diferente de" },
                "string": { "contains": "Contiene", "empty": "Vacío", "endsWith": "Termina con", "equals": "Igual a", "notEmpty": "No vacío", "startsWith": "Comienza con", "not": "Diferente de", "notContains": "No contiene", "notStartsWith": "No comienza con", "notEndsWith": "No termina con" },
                "array": { "not": "Diferente de", "equals": "Igual a", "empty": "Vacío", "contains": "Contiene", "notEmpty": "No vacío", "without": "Sin" }
            },
            "data": "Datos",
            "deleteTitle": "Eliminar regla de filtrado",
            "leftTitle": "Criterios anulados",
            "logicAnd": "Y",
            "logicOr": "O",
            "rightTitle": "Criterios de sangría",
            "title": { "0": "Constructor de búsqueda", "_": "Constructor de búsqueda (%d)" },
            "value": "Valor"
        },
        "searchPanes": {
            "clearMessage": "Limpiar todo",
            "collapse": { "0": "Paneles de búsqueda", "_": "Paneles de búsqueda (%d)" },
            "count": "{total}",
            "countFiltered": "{shown} ({total})",
            "emptyPanes": "Sin paneles de búsqueda",
            "loadMessage": "Cargando paneles de búsqueda",
            "title": "Filtros activos - %d",
            "showMessage": "Mostrar todos",
            "collapseMessage": "Colapsar todos"
        },
        "searchPlaceholder": "Término de búsqueda...",
        "datetime": {
            "previous": "Anterior",
            "next": "Próximo",
            "hours": "Horas",
            "minutes": "Minutos",
            "seconds": "Segundos",
            "unknown": "-",
            "amPm": ["am", "pm"],
            "weekdays": ["Dom", "Lun", "Mar", "Mié", "Jue", "Vie", "Sáb"],
            "months": ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"]
        }
    }
};

const dtGlobalConfig = {
    responsive: true,
    lengthChange: true,
    autoWidth: true,
    colReorder: true,
    order: [],
    lengthMenu: [10, 25, 50, 100, -1],
    pageLength: 100,
    dom: 'Blfrtip',
    buttons: [
        { extend: 'copy', className: 'btn btn-secondary', exportOptions: { columns: ':visible' } },
        { extend: 'csv', className: 'btn btn-success', exportOptions: { columns: ':visible' } },
        {
            extend: 'excel',
            className: 'btn btn-success',
            exportOptions: {
                columns: ':visible',
                stripHtml: false,
                format: {
                    body: function (data, row, column, node) {
                        if (typeof data === 'string') {
                            data = data.replace(/<br\s*\/?>/ig, '\n');
                            data = data.replace(/<[^>]*>?/gm, '');
                        }
                        return data;
                    }
                }
            }
        },
        {
            extend: 'pdf',
            className: 'btn btn-danger',
            exportOptions: {
                columns: ':visible',
                stripHtml: false,
                format: {
                    body: function (data, row, column, node) {
                        if (typeof data === 'string') {
                            data = data.replace(/<br\s*\/?>/ig, '\n');
                            data = data.replace(/<[^>]*>?/gm, '');
                        }
                        return data;
                    }
                }
            }
        },
        { extend: 'colvis', className: 'btn btn-info' },
        { extend: 'searchBuilder', className: 'btn btn-warning' }
    ]
};

// Objeto maestro que fusiona ambas configuraciones
const dtDefaults = {
    ...dtGlobalConfig,
    ...dtLanguage
};

/**
 * Vincula una animación de carga SweetAlert2 a las peticiones AJAX de una instancia DataTable.
 * @param {DataTable.Api} tablaInstancia - Instancia devuelta por .DataTable()
 * @param {string} mensaje - Título personalizado mientras carga
 */
function vincularSwalCargandoDT(tablaInstancia, mensaje = 'Cargando registros...') {
    if (!tablaInstancia) return;

    tablaInstancia.on('preXhr.dt', function () {
        Swal.fire({
            theme: localStorage.getItem('theme') || 'dark',
            title: mensaje,
            html: 'Por favor, espere un momento mientras se procesa la información.',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    });

    tablaInstancia.on('xhr.dt', function () {
        Swal.close();
    });

    tablaInstancia.on('error.dt', function () {
        Swal.fire({
            theme: localStorage.getItem('theme') || 'dark',
            icon: 'error',
            title: 'Error al cargar datos',
            text: 'No se pudo obtener la información del servidor. Intente nuevamente.'
        });
    });
}

// Indicación a DataTable sobre los formatos esperados para reconocer las fechas y horas como date y datetime con moment.js
DataTable.datetime('DD/MM/YYYY HH:mm:ss');
DataTable.datetime('DD/MM/YYYY HH:mm');
DataTable.datetime('DD/MM/YYYY');