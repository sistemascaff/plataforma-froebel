// Función para normalizar texto (quita acentos y convierte a minúsculas)
function normalizarTexto(texto) {
    if (!texto) return '';
    return texto.normalize('NFD').replace(/[\u0300-\u036f]/g, "").toLowerCase();
}

// Matcher personalizado para Select2
// Para utilizar esto en cualquier Select2 se le debe pasar el parámetro {matcher: matchFlexible}
function matchFlexible(params, data) {
    // Si no hay término de búsqueda, retorna todas las opciones
    if ($.trim(params.term) === '') {
        return data;
    }

    // Omitir si la opción no tiene texto
    if (typeof data.text === 'undefined') {
        return null;
    }

    let terminoBusqueda = normalizarTexto(params.term);
    let textoOpcion = normalizarTexto(data.text);

    // Dividir la búsqueda en palabras y validar que TODAS existan en el texto de la opción
    let palabras = terminoBusqueda.split(' ').filter(p => p.length > 0);
    let coincideTodas = palabras.every(palabra => textoOpcion.includes(palabra));

    if (coincideTodas) {
        return data;
    }

    return null;
}

// Crear objeto global de Helpers ANTES del document.ready
window.Helpers = window.Helpers || {};

// Agregar el helper al objeto global
window.Helpers.abreviarCurso = function (cadena) {
    if (!cadena) {
        return '';
    }

    cadena = cadena.toUpperCase().trim();
    const partes = cadena.split(' ');

    // Casos especiales
    const especiales = {
        'JARDIN MATERNAL': 'JM',
        'JARDIN INFANTIL': 'JI',
        'TALLER INICIAL ROT': 'TIR',
        'TALLER INICIAL WEISS': 'TIW',
        'PRE KINDER ROT': 'PKR',
        'PRE KINDER WEISS': 'PKW',
        'KINDER ROT': 'KR',
        'KINDER WEISS': 'KW',
    };

    if (especiales[cadena]) {
        return especiales[cadena];
    }

    // Tablas para los casos regulares
    const cursos = {
        'PRIMERO': '1',
        'SEGUNDO': '2',
        'TERCERO': '3',
        'CUARTO': '4',
        'QUINTO': '5',
        'SEXTO': '6',
    };

    const niveles = {
        'PRIMARIA': 'P',
        'SECUNDARIA': 'S',
    };

    const paralelos = {
        'ROT': 'R',
        'WEISS': 'W',
    };

    // Búsqueda y armado del resultado
    const curso = cursos[partes[0]] || '';
    const nivel = niveles[partes[2]] || '';
    const paralelo = paralelos[partes[3] || partes[2]] || '';

    return curso + nivel + paralelo;
};

window.actualizarTemaSelect2 = function () {
    const esOscuro = localStorage.getItem('theme') === 'dark';
    const clasesOscuras = 'bg-dark text-white';

    // 1. Actualizar las cajas de selección visibles en el formulario
    let $selecciones = $('.select2-selection');

    // 2. Actualizar las listas desplegables (dropdowns)
    // Usamos un selector amplio porque los dropdowns suelen inyectarse al final del <body> o en el modal
    let $desplegables = $('.select2-dropdown');

    if (esOscuro) {
        $selecciones.addClass(clasesOscuras);
        $desplegables.addClass(clasesOscuras);
    } else {
        $selecciones.removeClass(clasesOscuras);
        $desplegables.removeClass(clasesOscuras);
    }
};

// ─── TEMAS ─────────────────────────────────────────
$(document).ready(function () {
    // Obtener elementos
    const toggleButton = document.getElementById('toggle-theme');
    const htmlElement = document.documentElement;
    const icon = toggleButton.querySelector('i');

    // Función para aplicar el tema
    function setTheme(theme) {
        htmlElement.setAttribute('data-bs-theme', theme);

        // Cambiar el ícono según el tema
        if (theme === 'dark') {
            icon.classList.remove('fa-moon');
            icon.classList.remove('text-info');
            icon.classList.add('fa-sun');
            icon.classList.add('text-warning');
            toggleButton.classList.remove('btn-dark');
            toggleButton.classList.add('btn-light');
        } else {
            icon.classList.remove('fa-sun');
            icon.classList.remove('text-warning');
            icon.classList.add('fa-moon');
            icon.classList.add('text-info');
            toggleButton.classList.remove('btn-light');
            toggleButton.classList.add('btn-dark');
        }

        // Guardar preferencia en localStorage
        localStorage.setItem('theme', theme);

        // Actualizar clases de los Select2 dinámicamente
        if (typeof window.actualizarTemaSelect2 === 'function') {
            window.actualizarTemaSelect2();
        }
    }

    // Cargar tema guardado al cargar la página
    function loadTheme() {
        const savedTheme = localStorage.getItem('theme');

        // Si hay un tema guardado, usarlo; si no, usar 'dark' por defecto
        const theme = savedTheme || 'dark';
        setTheme(theme);
    }

    // Event listener para el botón
    toggleButton.addEventListener('click', function () {
        const currentTheme = htmlElement.getAttribute('data-bs-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        setTheme(newTheme);
    });

    // Cargar el tema al iniciar
    loadTheme();

    // Inicialización global y dinámica de Tooltips (Bootstrap 5)
    new bootstrap.Tooltip(document.body, {
        selector: '[data-bs-toggle="tooltip"]',
        container: 'body',
        trigger: 'hover'
    });
});

// ─── VISUALIZADOR DE IMÁGENES GLOBAL ─────────────────────────────────────────
$(document).on('click', '.zoomable-image', function () {
    // 1. Obtener la ruta de la imagen que se acaba de hacer clic
    const imgSrc = $(this).attr('src');

    // 2. Asignar esa ruta a la etiqueta <img> dentro del modal
    $('#modal-image-preview').attr('src', imgSrc);

    // 3. Instanciar y mostrar el modal usando la API de Bootstrap 5
    const imageViewer = new bootstrap.Modal(document.getElementById('image-viewer-modal'));
    imageViewer.show();
});

// Limpiar la imagen cuando el modal se cierra para evitar parpadeos visuales la próxima vez
$('#image-viewer-modal').on('hidden.bs.modal', function () {
    $('#modal-image-preview').attr('src', '');
});