/**
todo esto se aplica ina busqueda asincrona de productos 
 */

// El catálogo ya recibe del servidor los datos consultados por el controlador.
(() => {
    let solicitudActual = null;
    let secuenciaSolicitud = 0;
    let temporizadorFiltros = null;
    const botonFiltros = document.querySelector("[data-catalog-filter-toggle]");
    const vistaCompacta = window.matchMedia("(max-width: 760px)");

    const actualizarFiltros = (abiertos) => {
        const panelFiltros = document.getElementById("catalog-filters");
        if (!botonFiltros || !panelFiltros) {
            return;
        }

        const mostrarFiltros = !vistaCompacta.matches || abiertos;
        botonFiltros.hidden = !vistaCompacta.matches;
        botonFiltros.setAttribute("aria-expanded", String(mostrarFiltros));
        panelFiltros.hidden = !mostrarFiltros;
    };

    if (botonFiltros) {
        actualizarFiltros(false);
        botonFiltros.addEventListener("click", () => actualizarFiltros(botonFiltros.getAttribute("aria-expanded") !== "true"));
        vistaCompacta.addEventListener("change", () => actualizarFiltros(false));
        document.addEventListener("keydown", (evento) => {
            if (evento.key === "Escape" && vistaCompacta.matches && botonFiltros.getAttribute("aria-expanded") === "true"
                && evento.target.closest?.("#catalog-filters, [data-catalog-filter-toggle]")) {
                actualizarFiltros(false);
                botonFiltros.focus();
            }
        });
    }

    const cargarCatalogo = async (url, agregarHistorial = true) => {
        const catalogo = document.querySelector(".catalog-page");
        if (!catalogo) {
            return;
        }

        solicitudActual?.abort();
        solicitudActual = new AbortController();
        const secuencia = ++secuenciaSolicitud;
        catalogo.setAttribute("aria-busy", "true");

        try {
            const respuesta = await fetch(url, {
                headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" },
                signal: solicitudActual.signal,
            });
            if (!respuesta.ok) {
                throw new Error("No se pudo actualizar el catálogo.");
            }

            const html = await respuesta.text();
            if (secuencia !== secuenciaSolicitud) {
                return;
            }

            const documento = new DOMParser().parseFromString(html, "text/html");
            const sidebarNueva = documento.querySelector(".catalog-sidebar");
            const contenidoNuevo = documento.querySelector(".catalog-content");
            const sidebarActual = document.querySelector(".catalog-sidebar");
            const contenidoActual = document.querySelector(".catalog-content");
            if (!sidebarNueva || !contenidoNuevo || !sidebarActual || !contenidoActual) {
                throw new Error("La respuesta del catálogo está incompleta.");
            }

            sidebarActual.replaceWith(sidebarNueva);
            contenidoActual.replaceWith(contenidoNuevo);
            actualizarFiltros(botonFiltros?.getAttribute("aria-expanded") === "true");
            if (agregarHistorial) {
                window.history.pushState({ catalogo: true }, "", url);
            }
            document.querySelector("#productos")?.scrollIntoView({ behavior: "smooth", block: "start" });
        } catch (error) {
            if (error.name !== "AbortError") {
                catalogo.querySelector(".catalog-content")?.insertAdjacentHTML(
                    "afterbegin",
                    '<p class="alert alert-danger" role="alert">No se pudo actualizar el catálogo. Intenta nuevamente.</p>'
                );
            }
        } finally {
            if (secuencia === secuenciaSolicitud) {
                catalogo.removeAttribute("aria-busy");
            }
        }
    };

    document.addEventListener("submit", (evento) => {
        const formulario = evento.target.closest(".catalog-page form");
        if (!formulario || formulario.matches('[data-product-purchase-form]')) {
            return;
        }

        evento.preventDefault();
        const url = new URL(formulario.action, window.location.href);
        url.search = new URLSearchParams(new FormData(formulario)).toString();
        url.searchParams.delete("page");
        cargarCatalogo(url.toString());
    });

    document.addEventListener("change", (evento) => {
        if (evento.target.matches("[data-catalog-sort]")) {
            evento.target.form?.requestSubmit();
            return;
        }

        if (evento.target.matches(".catalog-facet-form input[type='checkbox']")) {
            window.clearTimeout(temporizadorFiltros);
            temporizadorFiltros = window.setTimeout(() => {
                evento.target.form?.requestSubmit();
            }, 180);
        }
    });

    document.addEventListener("click", (evento) => {
        const filtroEnlace = evento.target.closest(".catalog-filter-list a");
        if (filtroEnlace) {
            evento.preventDefault();
            cargarCatalogo(filtroEnlace.href);
            return;
        }

        const enlace = evento.target.closest(".catalog-pagination a");
        if (!enlace) {
            return;
        }

        evento.preventDefault();
        cargarCatalogo(enlace.href);
    });

    window.addEventListener("popstate", () => cargarCatalogo(window.location.href, false));

    const elementoModal = document.querySelector("[data-catalog-modal]");
    // Condicional: evalua "!elementoModal || typeof elementoModal.showModal !== "function"" para decidir si ejecuta el bloque siguiente.
    if (!elementoModal || typeof elementoModal.showModal !== "function") {
        return;
    }

    const imagenPrincipalModal = elementoModal.querySelector("[data-modal-main-image]");
    const marcadorImagenModal = elementoModal.querySelector("[data-modal-image-placeholder]");
    const miniaturasModal = [...elementoModal.querySelectorAll("[data-modal-thumb]")];
    const botonZoomModal = elementoModal.querySelector("[data-modal-zoom]");
    
    let indiceImagenSeleccionada = 0;
    const imagenesDisponiblesModal = miniaturasModal
        // Recorrido: usa map para procesar cada elemento y obtener o actualizar datos.
        .map((miniatura) => miniatura.dataset.src || "")
        // Recorrido: usa filter para procesar cada elemento y obtener o actualizar datos.
        .filter((rutaImagen) => rutaImagen !== "");

/**
 * Ejecuta la operación mostrarImagenModal utilizada por el módulo JavaScript.
 *
 * @param {*} indice - Parámetro recibido por la función.
 *
 * @returns {*} Resultado de la operación.
 */
    // Funcion: mostrarImagenModal concentra una tarea reutilizable del modulo.
    const mostrarImagenModal = (indice) => {
        // Condicional: evalua "!imagenesDisponiblesModal.length || !imagenPrincipalModal" para decidir si ejecuta el bloque siguiente.
        if (!imagenesDisponiblesModal.length || !imagenPrincipalModal) {
            return;
        }

        indiceImagenSeleccionada = (indice + imagenesDisponiblesModal.length) % imagenesDisponiblesModal.length;
        imagenPrincipalModal.src = imagenesDisponiblesModal[indiceImagenSeleccionada];
        imagenPrincipalModal.hidden = false;
        
        // Condicional: evalua "marcadorImagenModal" para decidir si ejecuta el bloque siguiente.
        if (marcadorImagenModal) {
            marcadorImagenModal.hidden = true;
        }
        
        botonZoomModal?.classList.remove("is-zoomed");

        // Recorrido: usa forEach para procesar cada elemento y obtener o actualizar datos.
        miniaturasModal.forEach((miniatura, indiceMiniatura) => {
            const estaSeleccionada = indiceMiniatura === indiceImagenSeleccionada;
            miniatura.classList.toggle("is-active", estaSeleccionada);
            miniatura.setAttribute(
                "aria-current",
                estaSeleccionada ? "true" : "false"
            );
        });
    };

    // Recorrido: usa forEach para procesar cada elemento y obtener o actualizar datos.
    miniaturasModal.forEach((miniatura, indice) => {
        // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
        miniatura.addEventListener("click", () => mostrarImagenModal(indice));
    });

    // Evento: escucha una interaccion del usuario o del navegador y ejecuta la funcion asociada cuando ocurre.
    imagenPrincipalModal?.addEventListener(
        "error",
        () => {
            imagenPrincipalModal.hidden = true;
            
            // Condicional: evalua "marcadorImagenModal" para decidir si ejecuta el bloque siguiente.
            if (marcadorImagenModal) {
                marcadorImagenModal.hidden = false;
            }
            
            // Condicional: evalua "miniaturasModal.length === 0" para decidir si ejecuta el bloque siguiente.
            if (miniaturasModal.length === 0) {
                return;
            }
            
            miniaturasModal[0].hidden = true;
        },
        { once: true }
    );

    // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
    botonZoomModal?.addEventListener("click", () => {
        // Condicional: evalua "imagenPrincipalModal && !imagenPrincipalModal.hidden" para decidir si ejecuta el bloque siguiente.
        if (imagenPrincipalModal && !imagenPrincipalModal.hidden) {
            botonZoomModal.classList.toggle("is-zoomed");
        }
    });

    // Elimina el parámetro del producto al cerrar para que una recarga no vuelva a abrir el detalle.
/**
 * Ejecuta la operación quitarProductoDeLaDireccion utilizada por el módulo JavaScript.
 *
 * @returns {*} Resultado de la operación.
 */
    // Funcion: quitarProductoDeLaDireccion concentra una tarea reutilizable del modulo.
    const quitarProductoDeLaDireccion = () => {
        const direccionUrl = new URL(window.location.href);
        
        // Condicional: evalua "!direccionUrl.searchParams.has("producto")" para decidir si ejecuta el bloque siguiente.
        if (!direccionUrl.searchParams.has("producto")) {
            return;
        }
        
        direccionUrl.searchParams.delete("producto");
        window.history.replaceState(window.history.state, "", direccionUrl);
    };

    // Recorrido: usa forEach para procesar cada elemento y obtener o actualizar datos.
    elementoModal.querySelectorAll("[data-modal-close]").forEach((botonCerrar) => {
        // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
        botonCerrar.addEventListener("click", () => elementoModal.close());
    });
    
    // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
    elementoModal.addEventListener("click", (evento) => {
        // Condicional: evalua "evento.target === elementoModal" para decidir si ejecuta el bloque siguiente.
        if (evento.target === elementoModal) {
            elementoModal.close();
        }
    });
    
    // Evento: escucha el evento close y ejecuta la funcion asociada cuando ocurre.
    elementoModal.addEventListener("close", quitarProductoDeLaDireccion);

    // Condicional: evalua "imagenesDisponiblesModal.length" para decidir si ejecuta el bloque siguiente.
    if (imagenesDisponiblesModal.length) {
        mostrarImagenModal(0);
    }

    // El atributo open permite mostrar una alternativa en línea si el navegador bloquea scripts.
    // Condicional: evalua "elementoModal.hasAttribute("open")" para decidir si ejecuta el bloque siguiente.
    if (elementoModal.hasAttribute("open")) {
        elementoModal.removeAttribute("open");
        elementoModal.showModal();
    }
})();
