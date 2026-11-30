/**
 * GUIA DE EXPOSICION JAVASCRIPT
 * Archivo: resources/js/layouts/tienda/encabezado.js
 * Este modulo contiene comportamiento de interfaz, eventos, validaciones y/o
 * comunicacion con el backend. Los comentarios explican el flujo sin cambiar la logica.
 */

/**
 * Ejecuta la operación inicializarEncabezado utilizada por el módulo JavaScript.
 *
 * @returns {*} Resultado de la operación.
 */
// Funcion: inicializarEncabezado concentra una tarea reutilizable del modulo.
const inicializarEncabezado = () => {
    const botonMenu = document.querySelector('.menu-toggle');
    const navegacion = document.querySelector('.navlinks');

    // Condicional: evalua "!botonMenu || !navegacion" para decidir si ejecuta el bloque siguiente.
    if (!botonMenu || !navegacion) {
        return;
    }

    const actualizarMenu = (abierto) => {
        navegacion.classList.toggle('open', abierto);
        botonMenu.setAttribute('aria-expanded', String(abierto));
        botonMenu.setAttribute('aria-label', abierto ? 'Cerrar menú' : 'Abrir menú');
    };

    botonMenu.addEventListener('click', () => actualizarMenu(!navegacion.classList.contains('open')));

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && navegacion.classList.contains('open')) {
            actualizarMenu(false);
            botonMenu.focus();
        }
    });

    window.matchMedia('(min-width: 1120px)').addEventListener('change', (evento) => {
        if (evento.matches) {
            actualizarMenu(false);
        }
    });
};

// Condicional: evalua "document.readyState === 'loading'" para decidir si ejecuta el bloque siguiente.
if (document.readyState === 'loading') {
    // Evento: escucha el evento DOMContentLoaded y ejecuta la funcion asociada cuando ocurre.
    document.addEventListener('DOMContentLoaded', inicializarEncabezado, { once: true });
// Caso alternativo: atiende la situacion en la que ninguna condicion anterior resulto verdadera.
} else {
    inicializarEncabezado();
}
