document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('newsletter-subscription-form');
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('subscribeModal'));

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(form);
        const payload = {
            name: formData.get('name') || '',
            email: formData.get('email') || '',
            frequency: 'weekly',
        };

        try {
            const response = await apiRequest(`${window.APP_BASE_URL}/newsletter/subscribe`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            if (response.success) {
                notifySuccess(response.message || 'Te has suscrito con éxito.');
                form.reset();
                modal.hide();
            }
        } catch (error) {
            notifyError(error.message || 'No se pudo completar la suscripción.');
        }
    });
});
