/** Muestra la validación nativa en español junto al campo, solo en Compras y logística. */
const rutaLogistica = /\/gestion\/(?:compras|proveedores|productos|categorias|marcas|inventario|organizacion\/almacenes)(?:\/|$)/;

if (rutaLogistica.test(window.location.pathname)) {
    const mensajes = (control) => {
        const nombre = control.closest('label')?.querySelector('span')?.textContent?.trim()
            || control.closest('label')?.childNodes[0]?.textContent?.trim()
            || control.getAttribute('aria-label')
            || 'este campo';
        const titulo = nombre.replace(/\s*\*\s*$/, '').trim().toLowerCase();
        if (control.validity.customError && control.validationMessage) return control.validationMessage;
        if (control.validity.valueMissing) return `Completa ${titulo}.`;
        if (control.validity.badInput || control.validity.typeMismatch) return `Ingresa un valor válido para ${titulo}.`;
        if (control.validity.rangeUnderflow) return `El valor de ${titulo} debe ser al menos ${control.min}.`;
        if (control.validity.rangeOverflow) return `El valor de ${titulo} no debe superar ${control.max}.`;
        if (control.validity.stepMismatch) return `Ingresa un valor válido para ${titulo}.`;
        if (control.validity.tooShort) return `Ingresa al menos ${control.minLength} caracteres en ${titulo}.`;
        if (control.validity.tooLong) return `Ingresa como máximo ${control.maxLength} caracteres en ${titulo}.`;
        if (control.validity.patternMismatch) return `Revisa el formato de ${titulo}.`;
        return `Revisa ${titulo}.`;
    };

    const salidaDe = (control) => {
        if (control.matches('[data-inventory-movement-form] *')) return null;
        let salida = control.nextElementSibling;
        if (!salida?.matches('[data-logistics-field-error]')) {
            salida = document.createElement('small');
            salida.className = 'tc-logistics-field-error';
            salida.dataset.logisticsFieldError = '';
            salida.hidden = true;
            control.insertAdjacentElement('afterend', salida);
        }
        return salida;
    };

    document.addEventListener('invalid', (event) => {
        const control = event.target;
        if (!(control instanceof HTMLInputElement || control instanceof HTMLSelectElement || control instanceof HTMLTextAreaElement)) return;
        if (!control.form || control.form.method.toLowerCase() === 'get' || !rutaLogistica.test(new URL(control.form.action).pathname)) return;
        if (control.form.noValidate) return;
        const salida = salidaDe(control);
        if (!salida) return;
        event.preventDefault();
        salida.textContent = mensajes(control);
        salida.hidden = false;
        control.setAttribute('aria-invalid', 'true');
    }, true);

    const limpiar = (event) => {
        const control = event.target;
        if (!(control instanceof HTMLInputElement || control instanceof HTMLSelectElement || control instanceof HTMLTextAreaElement)) return;
        const salida = control.nextElementSibling;
        if (!salida?.matches('[data-logistics-field-error]')) return;
        if (!control.validity.valid) return;
        salida.textContent = '';
        salida.hidden = true;
        control.removeAttribute('aria-invalid');
    };
    document.addEventListener('input', limpiar);
    document.addEventListener('change', limpiar);
}
