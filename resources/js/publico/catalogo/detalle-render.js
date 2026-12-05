const element = (tag, className = "", content = "") => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (content !== "") node.textContent = String(content);
    return node;
};

const publicUrl = (value, sameOrigin = false) => {
    if (typeof value !== "string" || !value.trim()) return "";
    try {
        const url = new URL(value, window.location.origin);
        if (
            !["http:", "https:"].includes(url.protocol) ||
            (sameOrigin && url.origin !== window.location.origin)
        )
            return "";
        return url.href;
    } catch {
        return "";
    }
};

const money = (value) =>
    `S/ ${Number(value || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const relatedCard = (product, csrf) => {
    const card = element("article", "related-card");
    const imageLink = element("a", "related-card-image");
    imageLink.href = publicUrl(product.detail_url, true) || "#";
    const imageUrl = publicUrl(product.image_url);
    if (imageUrl) {
        const image = element("img");
        image.src = imageUrl;
        image.alt = `${product.brand || ""} ${product.name || ""}`.trim();
        image.loading = "lazy";
        imageLink.append(image);
    } else {
        imageLink.append(element("i", "bi bi-box-seam"));
    }
    const body = element("div");
    body.append(
        element(
            "small",
            "",
            `${product.brand || ""} · ${product.category_name || ""}`,
        ),
    );
    const heading = element("h3");
    const detailLink = element("a", "", product.name || "");
    detailLink.href = imageLink.href;
    heading.append(detailLink);
    body.append(heading, element("strong", "", money(product.price)));
    const stock = Math.max(0, Number(product.stock || 0));
    body.append(
        element(
            "span",
            `related-stock ${stock ? "is-available" : "is-unavailable"}`,
            stock ? `${stock} disponibles` : "Sin stock",
        ),
    );

    const form = element("form", "related-product-form");
    form.action = publicUrl(product.cart_url, true) || "#";
    form.method = "post";
    form.dataset.productPurchaseForm = "";
    form.dataset.cartAsync = "true";
    form.dataset.variants = JSON.stringify(product.variants || []);
    const token = element("input");
    token.type = "hidden";
    token.name = "_token";
    token.value = csrf;
    const quantity = element("input");
    quantity.type = "hidden";
    quantity.name = "cantidad";
    quantity.value = "1";
    const button = element(
        "button",
        "btn btn-primary related-cart-button",
        stock ? " Agregar al carrito" : " Agotado",
    );
    button.type = "submit";
    button.dataset.cartSubmit = "";
    button.disabled = !stock;
    button.prepend(element("i", "bi bi-cart3"));
    form.append(token, quantity, button);
    body.append(form);
    card.append(imageLink, body);

    return card;
};

export function renderizarDetalle(root, product) {
    if (
        !product ||
        !Number.isInteger(product.id) ||
        !Array.isArray(product.gallery) ||
        !Array.isArray(product.variants) ||
        !Array.isArray(product.features) ||
        !Array.isArray(product.related)
    ) {
        throw new Error("El detalle JSON está incompleto.");
    }

    document.title = `${product.name || ""} | MD Technology Cell`;
    root.dataset.variantData = JSON.stringify(product.variants);
    root.dataset.favoriteInitial = product.is_favorite ? "1" : "0";
    root.dataset.ratingInitial = String(product.user_rating || 0);
    const categoryUrl = new URL(
        root.querySelector(".product-breadcrumbs a:nth-of-type(2)").href,
    );
    categoryUrl.searchParams.set("categoria", String(product.category_id));
    root.querySelector(".product-breadcrumbs a:nth-of-type(3)").href =
        categoryUrl.href;
    root.querySelector(".product-breadcrumbs a:nth-of-type(3)").textContent =
        product.category_name || "";
    root.querySelector(
        '.product-breadcrumbs [aria-current="page"]',
    ).textContent = product.name || "";
    root.querySelector(".related-products .section-head a").href =
        categoryUrl.href;
    const meta = root.querySelector(".product-detail-meta");
    meta.querySelector("strong").textContent = product.brand || "";
    meta.querySelector("span").textContent = product.category_name || "";
    meta.querySelector(".product-detail-badge")?.remove();
    if (product.badge)
        meta.append(element("span", "product-detail-badge", product.badge));
    root.querySelector(".detail-info h1").textContent = product.name || "";

    const gallery = root.querySelector("[data-gallery-thumbs]");
    const thumbnails = document.createDocumentFragment();
    const images = product.gallery
        .map((item) => publicUrl(item.url))
        .filter(Boolean);
    images.forEach((source, index) => {
        const thumb = element(
            "button",
            index ? "gallery-thumb" : "gallery-thumb active",
        );
        thumb.type = "button";
        thumb.dataset.src = source;
        thumb.setAttribute("aria-label", `Ver imagen ${index + 1}`);
        if (!index) thumb.setAttribute("aria-current", "true");
        const image = element("img");
        image.src = source;
        image.alt = "";
        image.loading = "lazy";
        thumb.append(image);
        thumbnails.append(thumb);
    });
    gallery.replaceChildren(thumbnails);
    gallery.hidden = images.length === 0;
    const mainImage = root.querySelector("[data-main-product-image]");
    mainImage.hidden = images.length === 0;
    if (images.length) mainImage.src = images[0];
    mainImage.alt = `${product.brand || ""} ${product.name || ""}`.trim();
    const placeholder = root.querySelector("[data-image-placeholder]");
    placeholder.hidden = images.length > 0;
    placeholder.className = `detail-product-placeholder detail-product-placeholder--${["audio", "celular"].includes(product.visual_type) ? product.visual_type : "accesorio"}`;
    placeholder.querySelector("strong").textContent = product.brand || "";
    placeholder.querySelector("i").className =
        `bi ${product.visual_type === "audio" ? "bi-headphones" : product.visual_type === "celular" ? "bi-phone" : "bi-box-seam"}`;
    root.querySelector("[data-gallery-counter]").textContent =
        `${images.length} imágenes`;
    document.querySelector("[data-zoom-image]").src = images[0] || "";
    document.querySelector("[data-zoom-image]").alt = product.name || "";

    root.querySelector("[data-current-price]").textContent = money(
        product.sale_price,
    );
    root.querySelector(".product-detail-old-price")?.remove();
    if (Number(product.discount) > 0) {
        const old = element("div", "product-detail-old-price");
        old.append(
            element("del", "", money(product.original_price)),
            element("span", "product-detail-discount", `-${product.discount}%`),
        );
        root.querySelector(".product-detail-price").append(old);
    }
    const stock = Math.max(0, Number(product.stock || 0));
    const stockLabel = root.querySelector("[data-current-stock]");
    stockLabel.dataset.stock = String(stock);
    stockLabel.className = `product-detail-stock ${stock ? "is-available" : "is-unavailable"}`;
    stockLabel.replaceChildren(
        element("i", `bi ${stock ? "bi-check-circle" : "bi-x-circle"}`),
        document.createTextNode(
            stock ? `${stock} unidades disponibles` : "Sin stock",
        ),
    );
    root.querySelector("[data-current-sku]").textContent =
        product.sku || "No registrado";
    root.querySelector("[data-rating-summary]").textContent =
        product.rating_count
            ? `Promedio: ${Number(product.rating_average).toFixed(1)}/5 (${product.rating_count} reseñas)`
            : "Sin valoración registrada";
    root.querySelector('[data-tab-target="reviews"]').textContent =
        `Reseñas (${product.rating_count})`;

    const firstVariant = product.variants[0];
    const variantInput = root.querySelector("[data-selected-variant]");
    variantInput.value = firstVariant ? String(firstVariant.id) : "";
    root.querySelector(".product-variant-selector")?.remove();
    if (product.variants.length) {
        const fieldset = element("fieldset", "product-variant-selector");
        fieldset.append(element("legend", "", "Variante"));
        const options = element("div", "variant-options");
        options.setAttribute("role", "radiogroup");
        options.setAttribute("aria-label", "Variantes disponibles");
        product.variants.forEach((variant, index) => {
            const label = element(
                "label",
                `variant-option ${index ? "" : "is-selected"} ${Number(variant.stock) > 0 ? "" : "is-disabled"}`.trim(),
            );
            const input = element("input");
            input.type = "radio";
            input.name = "variante_visual";
            input.value = String(variant.id);
            input.dataset.variantOption = "";
            input.checked = index === 0;
            input.disabled = Number(variant.stock) <= 0;
            label.append(input, element("span", "", variant.name || ""));
            options.append(label);
        });
        fieldset.append(options);
        root.querySelector("[data-product-form]").before(fieldset);
    }
    const quantity = root.querySelector("[data-quantity-input]");
    quantity.max = String(Math.max(1, stock));
    root.querySelectorAll(
        "[data-add-to-cart], .product-detail-buy--success",
    ).forEach((button) => {
        button.disabled = stock <= 0;
    });

    root.querySelectorAll("[data-rating-widget] [data-rating-value]").forEach(
        (button) => {
            button.querySelector("i").className =
                `bi ${Number(button.dataset.ratingValue) <= Math.floor(Number(product.rating_average)) ? "bi-star-fill" : "bi-star"}`;
        },
    );
    root.querySelector("[data-review-message]").textContent =
        root.dataset.authenticated === "1"
            ? product.user_rating
                ? "Tu valoración actual se guarda en tu cuenta."
                : "Selecciona una estrella para guardar tu valoración."
            : "Inicia sesión para guardar tu valoración en la base de datos.";
    root.querySelector("[data-favorite-status]").textContent =
        root.dataset.authenticated === "1"
            ? "Se guarda en tu cuenta"
            : "Inicia sesión para guardar";

    const description = root.querySelector('[data-tab-panel="description"]');
    description.querySelector("p").remove();
    const paragraph = element(
        "p",
        product.description ? "" : "empty-state",
        product.description ||
            "Este producto no tiene una descripción registrada.",
    );
    paragraph.style.whiteSpace = "pre-line";
    description.append(paragraph);
    const specifications = root.querySelector(".specification-table");
    const rows = [
        ["Marca", product.brand],
        ["Categoría", product.category_name],
        ["SKU", product.sku],
        ["Color", product.color],
        ["Almacenamiento / tipo", product.storage],
        ...product.features.map((feature) => [feature.name, feature.value]),
    ];
    specifications.replaceChildren(
        ...rows.map(([name, value]) => {
            const row = element("div");
            row.append(
                element("dt", "", name || ""),
                element("dd", "", value || "No registrado"),
            );
            return row;
        }),
    );

    const related = root.querySelector(".related-products");
    related.querySelector(".related-grid, .related-empty")?.remove();
    if (product.related.length) {
        const grid = element("div", "related-grid");
        const csrf =
            root.querySelector('[data-product-form] input[name="_token"]')
                ?.value || "";
        grid.replaceChildren(
            ...product.related.map((item) => relatedCard(item, csrf)),
        );
        related.append(grid);
    } else {
        related.append(
            element(
                "p",
                "empty-state related-empty",
                "No hay productos relacionados disponibles.",
            ),
        );
    }
}
