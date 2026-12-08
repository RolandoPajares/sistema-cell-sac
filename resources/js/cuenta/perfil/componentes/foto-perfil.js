/**
 * GUIA DE EXPOSICION JAVASCRIPT
 * Archivo: resources/js/cuenta/perfil/componentes/foto-perfil.js
 * Este modulo contiene comportamiento de interfaz, eventos, validaciones y/o
 * comunicacion con el backend. Los comentarios explican el flujo sin cambiar la logica.
 */

const dialog = document.querySelector('[data-profile-photo-dialog]');
const openButton = document.querySelector('[data-profile-photo-open]');
const photoInput = document.querySelector('[data-profile-photo-input]');

// Condicional: evalua "dialog && openButton" para decidir si ejecuta el bloque siguiente.
if (dialog && openButton) {
    // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
    openButton.addEventListener('click', () => dialog.showModal());

    // Recorrido: usa forEach para procesar cada elemento y obtener o actualizar datos.
    dialog.querySelectorAll('[data-profile-photo-close]').forEach((button) => {
        // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
        button.addEventListener('click', () => dialog.close());
    });

    // Evento: escucha el evento click y ejecuta la funcion asociada cuando ocurre.
    dialog.addEventListener('click', (event) => {
        // Condicional: evalua "event.target === dialog" para decidir si ejecuta el bloque siguiente.
        if (event.target === dialog) {
            dialog.close();
        }
    });
}

if (photoInput) {
    const photoForm = photoInput.form;
    const submit = photoForm.querySelector('[data-profile-photo-submit]');
    const photoError = photoForm.querySelector('[data-profile-photo-error]');
    const photoName = photoForm.querySelector('[data-profile-photo-name]');
    const formatos = ['image/jpeg', 'image/png', 'image/webp'];

    submit.disabled = !photoInput.files.length;
    photoInput.addEventListener('change', () => {
        const archivo = photoInput.files[0];
        let error = '';
        if (archivo?.type && !formatos.includes(archivo.type)) {
            error = 'Selecciona una imagen JPG, PNG o WebP.';
        } else if (archivo?.size > 2 * 1024 * 1024) {
            error = 'La fotografía puede pesar hasta 2 MB.';
        }

        photoInput.setCustomValidity(error);
        photoInput.setAttribute('aria-invalid', String(Boolean(error)));
        photoError.textContent = error;
        photoError.hidden = !error;
        photoName.textContent = archivo?.name ?? '';
        submit.disabled = !archivo || Boolean(error);
    });

    photoForm.addEventListener('submit', () => {
        submit.disabled = true;
        submit.textContent = 'Guardando…';
    });
}
