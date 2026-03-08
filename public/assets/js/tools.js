function readCSRFToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
}

function refreshCSRFToken(response) {
    const newToken = response.headers.get('X-CSRF-TOKEN');
    const meta = document.querySelector('meta[name="csrf-token"]');

    if (newToken && meta) {
        meta.setAttribute('content', newToken);
    }
}

function getJSONSafe(response) {
    const text = response.text();
    return text
        .then((raw) => {
            try {
                return JSON.parse(raw);
            } catch (error) {
                return { success: false, message: raw || 'Respuesta no válida del servidor.' };
            }
        });
}

async function apiRequest(url, options = {}) {
    const headers = {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': readCSRFToken(),
    };

    const config = {
        ...options,
        headers: {
            ...headers,
            ...(options.headers || {}),
        },
    };

    const response = await fetch(url, config);
    refreshCSRFToken(response);
    const data = await getJSONSafe(response);

    if (!response.ok) {
        throw new Error(data.message || 'Error en la petición.');
    }

    return data;
}

function notifySuccess(message, title = 'Éxito') {
    Swal.fire({
        icon: 'success',
        title,
        text: message,
        timer: 2200,
        showConfirmButton: false,
    });
}

function notifyError(message, title = 'Error') {
    Swal.fire({
        icon: 'error',
        title,
        text: message,
    });
}

function confirmAction(message, onConfirm) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí',
        cancelButtonText: 'Cancelar',
    }).then((result) => {
        if (result.isConfirmed && typeof onConfirm === 'function') {
            onConfirm();
        }
    });
}
