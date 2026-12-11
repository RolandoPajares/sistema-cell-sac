/**
 * GUIA DE EXPOSICION JAVASCRIPT
 * Archivo: resources/js/gestion/inventario-logistica/existencias-movimientos/listar-existencias.js
 * Este modulo contiene comportamiento de interfaz, eventos, validaciones y/o
 * comunicacion con el backend. Los comentarios explican el flujo sin cambiar la logica.
 */

// Evento: escucha el evento DOMContentLoaded y ejecuta la funcion asociada cuando ocurre.
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.querySelector('#registrar-movimiento-inventario');
    const page = document.querySelector('[data-inventory-page]');
    const productSelect = dialog?.querySelector('[data-inventory-product-select]');
    const productInput = dialog?.querySelector('[data-inventory-product-input]');
    const warehouseSelect = dialog?.querySelector('[data-inventory-warehouse-select]');
    const variantSelect = dialog?.querySelector('[data-inventory-variant-select]');
    const typeSelect = dialog?.querySelector('[data-inventory-type-select]');
    const quantityInput = dialog?.querySelector('[data-inventory-quantity]');
    const quantityLabel = dialog?.querySelector('[data-inventory-quantity-label]');
    const movementForm = dialog?.querySelector('[data-inventory-movement-form]');
    const saveButton = movementForm?.querySelector('[type="submit"]');
    const detailDialog = document.querySelector('[data-inventory-detail-dialog]');

    // Condicional: evalua "!dialog || !page || !productSelect || !productInput || !warehouseSelect || !variantSelect || !typeSelect || !quantityInput || !quantityLabel || !movementForm || !saveButton || !detailDialog" para decidir si ejecuta el bloque siguiente.
    if (!dialog || !page || !productSelect || !productInput || !warehouseSelect || !variantSelect || !typeSelect || !quantityInput || !quantityLabel || !movementForm || !saveButton || !detailDialog) {
        return;
    }

    const movementBaseUrl = movementForm.dataset.rutaBase.replace(/\/0$/, '');
    const baseVariantOption = variantSelect.querySelector('option[value=""]');
    const variantOptions = [...variantSelect.querySelectorAll('option[data-producto-id]')];

    // Funcion: updateMovementUrl concentra una tarea reutilizable del modulo.
    const updateMovementUrl = () => {
        const productId = productSelect.value;
        productInput.value = productId;
        movementForm.action = productId ? `${movementBaseUrl}/${encodeURIComponent(productId)}` : `${movementBaseUrl}/0`;
        saveButton.disabled = movementForm.dataset.hayProductos !== '1' || movementForm.dataset.hayAlmacenes !== '1';
    };

    // Funcion: updateAvailableVariants concentra una tarea reutilizable del modulo.
    const updateAvailableVariants = () => {
        const productId = productSelect.value;
        let productVariantCount = 0;

        // Recorrido: usa forEach para procesar cada elemento y obtener o actualizar datos.
        variantOptions.forEach((option) => {
            const belongsToProduct = option.dataset.productoId === productId;
            option.hidden = !belongsToProduct;
            option.disabled = !belongsToProduct;
            productVariantCount += belongsToProduct ? 1 : 0;
        });

        const requiresVariant = productId !== '' && productVariantCount > 0;
        baseVariantOption.hidden = requiresVariant;
        baseVariantOption.disabled = requiresVariant;
        variantSelect.required = requiresVariant;
        variantSelect.disabled = productId === '' || !requiresVariant;

        // Condicional: evalua "!requiresVariant || variantSelect.selectedOptions[0]?.dataset.productoId !== productId" para decidir si ejecuta el bloque siguiente.
        if (!requiresVariant || variantSelect.selectedOptions[0]?.dataset.productoId !== productId) {
            variantSelect.value = '';
        }
    };

    // Funcion: updateQuantityLabel concentra una tarea reutilizable del modulo.
    const updateQuantityLabel = () => {
        const isAdjustment = typeSelect.value === 'ajuste';
        quantityLabel.textContent = isAdjustment ? 'Existencias contadas (saldo final)' : 'Cantidad del movimiento';
        quantityInput.min = isAdjustment ? '0' : '1';
    };

    // Evento: escucha el evento change y ejecuta la funcion asociada cuando ocurre.
    productSelect.addEventListener('change', updateMovementUrl);
    // Evento: escucha el evento change y ejecuta la funcion asociada cuando ocurre.
    productSelect.addEventListener('change', updateAvailableVariants);
    // Evento: escucha el evento change y ejecuta la funcion asociada cuando ocurre.
    warehouseSelect.addEventListener('change', updateMovementUrl);
    // Evento: escucha el evento change y ejecuta la funcion asociada cuando ocurre.
    typeSelect.addEventListener('change', updateQuantityLabel);
    updateMovementUrl();
    updateAvailableVariants();
    updateQuantityLabel();

    const notesInput = movementForm.querySelector('[name="notas"]');
    const fields = [
        [productSelect, 'producto_id', 'Selecciona un producto.'],
        [warehouseSelect, 'almacen_id', 'Selecciona un almacén.'],
        [variantSelect, 'variante_id', 'Selecciona una variante.'],
        [typeSelect, 'tipo_movimiento', 'Selecciona el tipo de movimiento.'],
        [quantityInput, 'cantidad', 'Ingresa la cantidad del movimiento.'],
        [notesInput, 'notas', 'Ingresa el motivo u observación.'],
    ];
    const mostrarError = (control, nombre, mensaje) => {
        const salida = movementForm.querySelector(`[data-inventory-field-error="${nombre}"]`);
        salida.textContent = mensaje;
        salida.hidden = mensaje === '';
        control.setAttribute('aria-invalid', mensaje ? 'true' : 'false');
    };

    movementForm.noValidate = true;
    fields.forEach(([control, nombre]) => {
        control.addEventListener('input', () => mostrarError(control, nombre, ''));
        control.addEventListener('change', () => mostrarError(control, nombre, ''));
    });
    movementForm.addEventListener('submit', (event) => {
        updateMovementUrl();
        let primerError = null;
        fields.forEach(([control, nombre, requerido]) => {
            let mensaje = control.required && !String(control.value).trim() ? requerido : '';
            if (!mensaje && control === quantityInput && control.value !== '') {
                const cantidad = Number(control.value);
                if (!Number.isInteger(cantidad) || cantidad < Number(control.min) || cantidad > Number(control.max)) {
                    mensaje = `Ingresa una cantidad entera entre ${control.min} y ${control.max}.`;
                }
            }
            mostrarError(control, nombre, mensaje);
            if (mensaje && !primerError) primerError = control;
        });
        if (primerError) {
            event.preventDefault();
            primerError.focus();
        }
    });

    // Evento: escucha el evento change y ejecuta la funcion asociada cuando ocurre.
    page.querySelector('[data-inventory-per-page]')?.addEventListener('change', (event) => event.currentTarget.form.submit());

    // Recorrido: usa forEach para procesar cada elemento y obtener o actualizar datos.
    page.querySelectorAll('[data-open-inventory-movement]').forEach((button) => {
        // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
        button.addEventListener('click', () => {
            // Condicional: evalua "button.dataset.inventoryProduct" para decidir si ejecuta el bloque siguiente.
            if (button.dataset.inventoryProduct) {
                productSelect.value = button.dataset.inventoryProduct;
            }
            // Condicional: evalua "button.dataset.movementType" para decidir si ejecuta el bloque siguiente.
            if (button.dataset.movementType) {
                typeSelect.value = button.dataset.movementType;
            }
            updateAvailableVariants();
            updateMovementUrl();
            updateQuantityLabel();
            dialog.showModal();
        });
    });

    // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
    document.querySelectorAll('[data-close-inventory-movement]').forEach((button) => button.addEventListener('click', () => dialog.close()));
    // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
    dialog.addEventListener('click', (event) => {
        // Condicional: evalua "event.target === dialog" para decidir si ejecuta el bloque siguiente.
        if (event.target === dialog) {
            dialog.close();
        }
    });

    // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
    page.querySelectorAll('[data-open-inventory-detail]').forEach((button) => button.addEventListener('click', () => {
        const row = button.closest('tr');
        const details = detailDialog.querySelector('[data-inventory-detail-fields]');
        const headings = [...row.closest('table').querySelectorAll('thead th')];
        const cells = [...row.querySelectorAll('td')];
        details.replaceChildren();
        // Recorrido: usa forEach para procesar cada elemento y obtener o actualizar datos.
        cells.slice(0, headings.length - 1).forEach((cell, index) => {
            const wrapper = document.createElement('div');
            const term = document.createElement('dt');
            const description = document.createElement('dd');
            term.textContent = headings[index]?.textContent.trim() ?? `Dato ${index + 1}`;
            description.textContent = cell.textContent.trim();
            wrapper.append(term, description);
            details.append(wrapper);
        });
        detailDialog.showModal();
    }));

    // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
    page.querySelectorAll('[data-open-movement-detail]').forEach((button) => button.addEventListener('click', () => {
        const details = detailDialog.querySelector('[data-inventory-detail-fields]');
        const fields = [
            ['Tipo', button.dataset.tipo],
            ['Cantidad', button.dataset.cantidad],
            ['Fecha', button.dataset.fecha],
            ['Usuario', button.dataset.usuario],
            ['Producto', button.dataset.producto],
            ['Variante', button.dataset.variante],
            ['Almacén', button.dataset.almacen],
            ['Motivo', button.dataset.notas],
            ['Documento', button.dataset.documento],
        ];
        details.replaceChildren();
        // Recorrido: usa forEach para procesar cada elemento y obtener o actualizar datos.
        fields.forEach(([label, value]) => {
            const wrapper = document.createElement('div');
            const term = document.createElement('dt');
            const description = document.createElement('dd');
            term.textContent = label;
            description.textContent = value || '—';
            wrapper.append(term, description);
            details.append(wrapper);
        });
        detailDialog.showModal();
    }));

    // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
    detailDialog.querySelectorAll('[data-close-inventory-detail]').forEach((button) => button.addEventListener('click', () => detailDialog.close()));
    // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
    detailDialog.addEventListener('click', (event) => {
        // Condicional: evalua "event.target === detailDialog" para decidir si ejecuta el bloque siguiente.
        if (event.target === detailDialog) {
            detailDialog.close();
        }
    });

    // Condicional: evalua "page.dataset.hasErrors === '1'" para decidir si ejecuta el bloque siguiente.
    if (page.dataset.hasErrors === '1' && movementForm.dataset.formError === '1') {
        const popup = document.querySelector('[data-popup]');
        if (!popup || !document.querySelector('[data-popup-flash]')) {
            dialog.showModal();
        } else {
            let popupMostrado = !popup.hidden;
            const observarCierre = new MutationObserver(() => {
                if (!popup.hidden) popupMostrado = true;
                else if (popupMostrado) {
                    observarCierre.disconnect();
                    dialog.showModal();
                }
            });
            observarCierre.observe(popup, { attributes: true, attributeFilter: ['hidden'] });
        }
    }
});
