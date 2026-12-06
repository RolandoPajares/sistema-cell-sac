import { debounce } from "../../utilidades/debounce.js";
import { get } from "../../nucleo/http.js";

(() => {
    // Este módulo solicita el listado JSON, crea las tarjetas y actualiza la cuadrícula.
    let solicitudActual = null;
    let secuenciaSolicitud = 0;
    const catalogo = document.querySelector(".catalog-page");
    if (!catalogo) return;
    if (catalogo.dataset.renderMode === "html") return;
    const plantilla = document.querySelector("#catalog-product-template");
    const formatoPrecio = (valor) =>
        `S/ ${Number(valor).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
   
    // Valida destinos recibidos desde la API antes de asignarlos a href o src.
    const urlSegura = (valor, permitirExterna = false) => {
        try {
            const url = new URL(valor, window.location.href);
            return ["http:", "https:"].includes(url.protocol) &&
                (permitirExterna || url.origin === window.location.origin)
                ? url.href
                : null;
        } catch {
            return null;
        }
    };
    const estado = (mensaje, tipo = "") => {
        const elemento = catalogo.querySelector(".catalog-async-status");
        elemento.hidden = !mensaje;
        elemento.className = `catalog-async-status alert ${tipo}`;
        elemento.replaceChildren(document.createTextNode(mensaje));
        return elemento;
    };

    // Construye una tarjeta individual con los datos recibidos desde la API.
    const crearTarjeta = (producto) => {
        // Clona la plantilla HTML para conservar la estructura visual del catálogo.
        const tarjeta = plantilla.content.firstElementChild.cloneNode(true);
        const enlace = urlSegura(producto.detail_url);
        if (!enlace)
            throw new Error("La respuesta contiene un enlace inválido.");
        const nombre = `${producto.brand || ""} ${producto.name || ""}`.trim();
        tarjeta.querySelector(".catalog-product-image-link").href = enlace;
        tarjeta.querySelector(".catalog-product-image-link").ariaLabel =
            `Ver ${nombre}`;
        tarjeta.querySelector(".catalog-product-name").href = enlace;
        tarjeta.querySelector(".catalog-product-name").textContent =
            producto.name;
        tarjeta.querySelector(
            ".catalog-product-meta span:first-child",
        ).textContent = producto.brand || "";
        tarjeta.querySelector(
            ".catalog-product-meta span:last-child",
        ).textContent = producto.category_name || "";
        const textoDescripcion = String(producto.description || "").replace(
            /<[^>]*>/g,
            "",
        );
        const descripcion =
            textoDescripcion.length > 38
                ? `${textoDescripcion.slice(0, 35)}...`
                : textoDescripcion;
        tarjeta.querySelector(".catalog-product-specs").textContent =
            `${producto.storage ? `${producto.storage} · ` : ""}${descripcion}`.trim();
        const imagen = urlSegura(producto.image_url, true);
        tarjeta.querySelector(".catalog-product-photo").hidden = !imagen;
        tarjeta.querySelector(".catalog-accessory-shape").hidden =
            Boolean(imagen);
        if (imagen) {
            tarjeta.querySelector(".catalog-product-photo").src = imagen;
            tarjeta.querySelector(".catalog-product-photo").alt = nombre;
        }
        const badge = tarjeta.querySelector(".badge");
        badge.hidden = !producto.badge && !producto.discount;
        badge.textContent = producto.badge || "Oferta";
        const descuento = tarjeta.querySelector(".catalog-product-pricing div");
        descuento.hidden = !producto.discount;
        descuento.querySelector("del").textContent = formatoPrecio(
            producto.original_price,
        );
        descuento.querySelector("span").textContent = `-${producto.discount}%`;
        tarjeta.querySelector(".catalog-product-sale-price").textContent =
            formatoPrecio(producto.price);
        tarjeta.querySelector(".catalog-product-stock").textContent =
            producto.stock > 0
                ? `${producto.stock} unidades disponibles`
                : "Agotado";
        const formulario = tarjeta.querySelector("form");
        formulario.action = catalogo.dataset.cartUrlTemplate.replace(
            "__PRODUCT__",
            String(producto.id),
        );
        formulario.dataset.variants = JSON.stringify(producto.variants || []);
        formulario.querySelector('[name="_token"]').value =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const boton = formulario.querySelector("button");
        boton.disabled = producto.stock <= 0;
        boton.querySelector("span").textContent =
            producto.stock > 0 ? "Agregar al carrito" : "Agotado";
        if (catalogo.dataset.authenticated !== "1") {
            boton.type = "button";
            boton.dataset.cartAddTrigger = "";
            boton.dataset.loginUrl = catalogo.dataset.loginUrl;
            boton.dataset.loginLabel = "Iniciar sesión";
            formulario.hidden = true;
            formulario.before(boton);
        }
        return tarjeta;
    };
    const crearEnlace = (texto, url, clase, actual = false) => {
        const elemento = document.createElement(actual ? "span" : "a");
        elemento.className = clase;
        elemento.textContent = texto;
        if (actual) elemento.setAttribute("aria-current", "page");
        else elemento.href = url;
        return elemento;
    };
    const renderizarPaginacion = (meta, url) => {
        const contenedor = catalogo.querySelector(".pagination");
        if (!Number.isInteger(meta?.last_page) || meta.last_page < 2) {
            contenedor.replaceChildren();
            return;
        }
        const nav = document.createElement("nav");
        nav.className = "catalog-pagination";
        nav.setAttribute("aria-label", "Paginación del catálogo");
        const resumen = document.createElement("p");
        resumen.className = "catalog-pagination__summary";
        resumen.append("Mostrando ");
        for (const [indice, valor] of [
            meta.from,
            meta.to,
            meta.total,
        ].entries()) {
            const cifra = document.createElement("strong");
            cifra.textContent = String(valor);
            resumen.append(
                cifra,
                indice === 0 ? " a " : indice === 1 ? " de " : " productos",
            );
        }
        const controles = document.createElement("div");
        controles.className = "catalog-pagination__controls";
        const direccion = (pagina) => {
            const destino = new URL(url);
            destino.searchParams.set("page", pagina);
            return destino.href;
        };
        const botonPagina = (texto, pagina, icono, deshabilitado, relacion) => {
            const boton = document.createElement(deshabilitado ? "span" : "a");
            boton.className = deshabilitado
                ? "catalog-pagination__disabled"
                : "catalog-pagination__link";
            boton.textContent = texto;
            if (deshabilitado) boton.setAttribute("aria-disabled", "true");
            else {
                boton.href = direccion(pagina);
                boton.rel = relacion;
            }
            const i = document.createElement("i");
            i.className = `bi bi-chevron-${icono}`;
            i.setAttribute("aria-hidden", "true");
            if (icono === "left") boton.prepend(i);
            else boton.append(i);
            return boton;
        };
        controles.append(
            botonPagina(
                "Anterior",
                Math.max(1, meta.current_page - 1),
                "left",
                meta.current_page === 1,
                "prev",
            ),
        );
        const paginas = document.createElement("div");
        paginas.className = "catalog-pagination__pages";
        const visibles = [
            ...new Set(
                [
                    1,
                    meta.last_page,
                    meta.current_page - 1,
                    meta.current_page,
                    meta.current_page + 1,
                ].filter((pagina) => pagina >= 1 && pagina <= meta.last_page),
            ),
        ].sort((a, b) => a - b);
        for (const [indice, pagina] of visibles.entries()) {
            if (indice > 0 && pagina - visibles[indice - 1] > 1) {
                const puntos = document.createElement("span");
                puntos.className = "catalog-pagination__ellipsis";
                puntos.setAttribute("aria-hidden", "true");
                puntos.textContent = "…";
                paginas.append(puntos);
            }
            paginas.append(
                crearEnlace(
                    String(pagina),
                    direccion(pagina),
                    pagina === meta.current_page
                        ? "catalog-pagination__current"
                        : "catalog-pagination__link",
                    pagina === meta.current_page,
                ),
            );
        }
        controles.append(
            paginas,
            botonPagina(
                "Siguiente",
                Math.min(meta.last_page, meta.current_page + 1),
                "right",
                meta.current_page === meta.last_page,
                "next",
            ),
        );
        nav.append(resumen, controles);
        contenedor.replaceChildren(nav);
    };
    const renderizarFiltros = (filtros, url) => {
        const parametros = new URL(url).searchParams;
        const listaCategorias = catalogo.querySelector(
            ".catalog-sidebar .catalog-filter-list",
        );
        const categoriaActual = parametros.get("categoria");
        const categorias = [
            crearEnlace(
                "Todas las categorías",
                urlSin(url, "categoria"),
                categoriaActual ? "" : "is-active",
            ),
        ];
        for (const categoria of filtros.categories) {
            const destino = new URL(url);
            destino.searchParams.set("categoria", categoria.id);
            destino.searchParams.delete("page");
            categorias.push(
                crearEnlace(
                    categoria.name,
                    destino.href,
                    String(categoria.id) === categoriaActual ? "is-active" : "",
                ),
            );
        }
        listaCategorias.replaceChildren(...categorias);
        const formulario = catalogo.querySelector(".catalog-facet-form");
        const listas = formulario.querySelectorAll(".catalog-filter-list");
        const marcas = document.createDocumentFragment();
        const checkbox = (nombre, valor, etiqueta, cantidad, seleccionado) => {
            const label = document.createElement("label");
            label.className = "catalog-check-option";
            const input = document.createElement("input");
            input.type = "checkbox";
            input.name = nombre;
            input.value = valor;
            input.checked = seleccionado;
            const span = document.createElement("span");
            span.textContent = etiqueta;
            const small = document.createElement("small");
            small.textContent = cantidad;
            label.append(input, span, small);
            return label;
        };
        for (const marca of filtros.brands)
            marcas.append(
                checkbox(
                    "marca[]",
                    marca.name,
                    marca.name,
                    marca.count,
                    parametros.getAll("marca[]").includes(marca.name),
                ),
            );
        listas[0].replaceChildren(marcas);
        formulario
            .querySelectorAll(".catalog-filter-attribute")
            .forEach((elemento) => elemento.remove());
        const boton = formulario.querySelector('button[type="submit"]');
        for (const atributo of filtros.attributes) {
            const details = document.createElement("details");
            details.className =
                "catalog-filter-section catalog-filter-attribute";
            details.open = true;
            const summary = document.createElement("summary");
            summary.textContent = atributo.name;
            const lista = document.createElement("div");
            lista.className = "catalog-filter-list";
            lista.setAttribute("aria-label", atributo.name);
            for (const valor of atributo.values)
                lista.append(
                    checkbox(
                        `atributos[${atributo.id}][]`,
                        valor.id,
                        valor.name,
                        valor.count,
                        parametros
                            .getAll(`atributos[${atributo.id}][]`)
                            .includes(String(valor.id)),
                    ),
                );
            details.append(summary, lista);
            boton.before(details);
        }
        for (const nombre of ["q", "categoria", "min", "max", "orden"]) {
            const input = formulario.querySelector(`input[name="${nombre}"]`);
            if (input) input.value = parametros.get(nombre) || "";
        }
        for (const nombre of ["min", "max"]) {
            const input = catalogo.querySelector(
                `.catalog-price-filter input[name="${nombre}"]`,
            );
            if (input) input.value = parametros.get(nombre) || "";
        }
        catalogo.querySelector("#catalog-search-input").value =
            parametros.get("q") || "";
        const busquedaEncabezado = document.querySelector(
            '.header-search input[name="q"]',
        );
        if (busquedaEncabezado)
            busquedaEncabezado.value = parametros.get("q") || "";
        catalogo.querySelector("#catalog-sort").value =
            parametros.get("orden") || "nuevo";
        catalogo.querySelector(".catalog-heading h1").textContent =
            filtros.categories.find(
                (item) => String(item.id) === categoriaActual,
            )?.name || "Catálogo";
    };
    const urlSin = (url, nombre) => {
        const destino = new URL(url);
        destino.searchParams.delete(nombre);
        destino.searchParams.delete("page");
        return destino.href;
    };
    const busqueda = debounce(
        () => catalogo.querySelector("#catalog-search-form")?.requestSubmit(),
        300,
    );
    let busquedaPendiente = false;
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
        botonFiltros.addEventListener("click", () =>
            actualizarFiltros(
                botonFiltros.getAttribute("aria-expanded") !== "true",
            ),
        );
        vistaCompacta.addEventListener("change", () =>
            actualizarFiltros(false),
        );
        document.addEventListener("keydown", (evento) => {
            if (
                evento.key === "Escape" &&
                vistaCompacta.matches &&
                botonFiltros.getAttribute("aria-expanded") === "true" &&
                evento.target.closest?.(
                    "#catalog-filters, [data-catalog-filter-toggle]",
                )
            ) {
                actualizarFiltros(false);
                botonFiltros.focus();
            }
        });
    }

    const cargarCatalogo = async (
        url,
        agregarHistorial = true,
        desplazar = true,
        conservarBusqueda = true,
    ) => {
        busqueda.cancel();
        if (busquedaPendiente && conservarBusqueda) {
            const destino = new URL(url);
            destino.searchParams.set(
                "q",
                catalogo.querySelector("#catalog-search-input").value,
            );
            destino.searchParams.delete("page");
            url = destino.href;
        }
        busquedaPendiente = false;
        solicitudActual?.abort();
        solicitudActual = new AbortController();
        const secuencia = ++secuenciaSolicitud;
        catalogo.setAttribute("aria-busy", "true");
        estado("Cargando productos…");

        try {
            // Construye la URL de la API y conserva q=Samsung junto con los demás filtros.
            const api = new URL(catalogo.dataset.catalogApiUrl);
            api.search = new URL(url).search;

            // Solicita el JSON; AbortController cancela la búsqueda anterior si seguía pendiente.
            const respuesta = await get(api.href, {
                signal: solicitudActual.signal,
                expectJson: true,
            });
            if (secuencia !== secuenciaSolicitud) {
                return;
            }
            if (
                !Array.isArray(respuesta?.data) ||
                !Number.isInteger(respuesta?.meta?.current_page) ||
                !Number.isInteger(respuesta?.meta?.last_page) ||
                !Array.isArray(respuesta?.filters?.categories) ||
                !Array.isArray(respuesta?.filters?.brands) ||
                !Array.isArray(respuesta?.filters?.attributes)
            ) {
                throw new Error("La respuesta del catálogo está incompleta.");
            }

            // Acumula las tarjetas fuera del DOM para insertarlas juntas al final.
            const tarjetas = document.createDocumentFragment();
            // Recorre los productos y construye una tarjeta para cada resultado.
            for (const producto of respuesta.data)
                tarjetas.append(crearTarjeta(producto));
            if (!respuesta.data.length) {
                const vacio = document.createElement("div");
                vacio.className = "empty panel catalog-empty";
                vacio.textContent =
                    "No encontramos productos con esos filtros.";
                tarjetas.append(vacio);
            }
            renderizarFiltros(respuesta.filters, url);
            renderizarPaginacion(respuesta.meta, url);
            // Reemplaza el contenido anterior y muestra los resultados en pantalla.
            catalogo
                .querySelector(".catalog-product-grid")
                .replaceChildren(tarjetas);
            actualizarFiltros(
                botonFiltros?.getAttribute("aria-expanded") === "true",
            );
            if (agregarHistorial) {
                window.history.pushState({ catalogo: true }, "", url);
            }
            if (desplazar)
                document
                    .querySelector("#productos")
                    ?.scrollIntoView({ behavior: "smooth", block: "start" });
            estado("");
        } catch (error) {
            if (
                error.name !== "AbortError" &&
                secuencia === secuenciaSolicitud
            ) {
                const mensaje = estado(
                    "No se pudo actualizar el catálogo. ",
                    "alert-danger",
                );
                const boton = document.createElement("button");
                boton.type = "button";
                boton.className = "btn btn-ghost";
                boton.textContent = "Reintentar";
                boton.addEventListener(
                    "click",
                    () => cargarCatalogo(url, agregarHistorial),
                    { once: true },
                );
                mensaje.append(boton);
            }
        } finally {
            if (secuencia === secuenciaSolicitud) {
                catalogo.removeAttribute("aria-busy");
            }
        }
    };

    document.addEventListener("submit", (evento) => {
        const formulario = evento.target.closest(".catalog-page form");
        if (!formulario || formulario.matches("[data-product-purchase-form]")) {
            return;
        }

        evento.preventDefault();
        busqueda.cancel();
        const url = new URL(window.location.href);
        const datos = new URLSearchParams(new FormData(formulario));
        if (formulario.id === "catalog-search-form") {
            url.searchParams.set("q", datos.get("q") || "");
            url.searchParams.set("orden", datos.get("orden") || "nuevo");
        } else if (formulario.matches(".catalog-price-filter")) {
            for (const nombre of ["min", "max"]) {
                if (datos.get(nombre))
                    url.searchParams.set(nombre, datos.get(nombre));
                else url.searchParams.delete(nombre);
            }
        } else if (formulario.matches(".catalog-facet-form")) {
            for (const clave of [...url.searchParams.keys()]) {
                if (clave === "marca[]" || clave.startsWith("atributos["))
                    url.searchParams.delete(clave);
            }
            for (const [clave, valor] of datos) {
                if (clave === "marca[]" || clave.startsWith("atributos["))
                    url.searchParams.append(clave, valor);
            }
        }
        url.searchParams.delete("page");
        cargarCatalogo(url.toString());
    });

    document.addEventListener("change", (evento) => {
        if (evento.target.matches("[data-catalog-sort]")) {
            evento.target.form?.requestSubmit();
            return;
        }

        if (
            evento.target.matches(".catalog-facet-form input[type='checkbox']")
        ) {
            busqueda.cancel();
            evento.target.form?.requestSubmit();
        }
    });

    document.addEventListener("input", (evento) => {
        if (
            !evento.target.matches("#catalog-search-input") ||
            evento.isComposing
        )
            return;
        busquedaPendiente = true;
        solicitudActual?.abort();
        secuenciaSolicitud++;
        busqueda();
    });

    document.addEventListener("compositionstart", (evento) => {
        if (!evento.target.matches("#catalog-search-input")) return;
        busqueda.cancel();
        busquedaPendiente = true;
        solicitudActual?.abort();
        secuenciaSolicitud++;
    });

    document.addEventListener("compositionend", (evento) => {
        if (evento.target.matches("#catalog-search-input")) {
            busquedaPendiente = true;
            solicitudActual?.abort();
            secuenciaSolicitud++;
            busqueda();
        }
    });

    document.addEventListener("click", (evento) => {
        const limpiarFiltros = evento.target.closest(
            ".catalog-facet-form a[href]",
        );
        if (limpiarFiltros) {
            evento.preventDefault();
            cargarCatalogo(limpiarFiltros.href);
            return;
        }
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

    window.addEventListener("popstate", () =>
        cargarCatalogo(window.location.href, false, true, false),
    );
    window.addEventListener("pagehide", () => busqueda.cancel());
    if (catalogo.dataset.initialRendered !== "true") {
        cargarCatalogo(window.location.href, false, false);
    }

    const elementoModal = document.querySelector("[data-catalog-modal]");
    // Condicional: evalua "!elementoModal || typeof elementoModal.showModal !== "function"" para decidir si ejecuta el bloque siguiente.
    if (!elementoModal || typeof elementoModal.showModal !== "function") {
        return;
    }

    const imagenPrincipalModal = elementoModal.querySelector(
        "[data-modal-main-image]",
    );
    const marcadorImagenModal = elementoModal.querySelector(
        "[data-modal-image-placeholder]",
    );
    const miniaturasModal = [
        ...elementoModal.querySelectorAll("[data-modal-thumb]"),
    ];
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

        indiceImagenSeleccionada =
            (indice + imagenesDisponiblesModal.length) %
            imagenesDisponiblesModal.length;
        imagenPrincipalModal.src =
            imagenesDisponiblesModal[indiceImagenSeleccionada];
        imagenPrincipalModal.hidden = false;

        // Condicional: evalua "marcadorImagenModal" para decidir si ejecuta el bloque siguiente.
        if (marcadorImagenModal) {
            marcadorImagenModal.hidden = true;
        }

        botonZoomModal?.classList.remove("is-zoomed");

        // Recorrido: usa forEach para procesar cada elemento y obtener o actualizar datos.
        miniaturasModal.forEach((miniatura, indiceMiniatura) => {
            const estaSeleccionada =
                indiceMiniatura === indiceImagenSeleccionada;
            miniatura.classList.toggle("is-active", estaSeleccionada);
            miniatura.setAttribute(
                "aria-current",
                estaSeleccionada ? "true" : "false",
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
        { once: true },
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
    elementoModal
        .querySelectorAll("[data-modal-close]")
        .forEach((botonCerrar) => {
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
