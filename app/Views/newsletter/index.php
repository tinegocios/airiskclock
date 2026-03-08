<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-12">
        <div class="position-relative overflow-hidden rounded-4 hero-video-card mb-4">
            <video class="hero-video" autoplay muted loop playsinline preload="metadata">
                <source src="<?= base_url('assets/video.mp4') ?>" type="video/mp4">
            </video>
            <div class="hero-video-overlay"></div>
            <div class="hero-content card-body text-white p-5 position-relative">
                <p class="text-white-75 mb-2">Boletín semanal de riesgo tecnológico</p>
                <h1 class="display-6 fw-bold mb-3">AI Catastrophic Risk Index</h1>
                <p class="mb-3">Cada semana recibes una edición única (AI Catastrophic Risk Index) con señales de medios globales, mercados y seguridad de infraestructura crítica.</p>
                <button
                    type="button"
                    class="btn btn-light"
                    data-bs-toggle="modal"
                    data-bs-target="#subscribeModal">
                    <i class="fa-solid fa-paper-plane me-2"></i>Suscribirme
                </button>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">
                <i class="fa-solid fa-envelope-open-text me-2"></i> Última publicación
            </div>
            <div class="card-body newsletter-example">
                <div id="newsletter-content" class="small">
                    <p class="text-muted">
                        <strong>Última edición:</strong>
                        <?= esc(date('d/m/Y H:i', strtotime($latestPublication['generated_at'] ?? date('Y-m-d H:i:s')))) ?>
                    </p>
                    <h4><?= esc($latestPublication['subject'] ?? 'Boletín semanal') ?></h4>
                    <?= $latestPublication['content_html'] ?? '<p class="text-muted">Aún no hay contenido generado.</p>' ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="subscribeModal" tabindex="-1" aria-labelledby="subscribeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="subscribeModalLabel">Suscribirte al newsletter</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form id="newsletter-subscription-form" class="vstack gap-3">
                    <div>
                        <label class="form-label" for="subscriber-name">Nombre</label>
                        <input id="subscriber-name" type="text" name="name" class="form-control" placeholder="Tu nombre" maxlength="120">
                    </div>
                    <div>
                        <label class="form-label" for="subscriber-email">Correo</label>
                        <input id="subscriber-email" type="email" name="email" class="form-control" placeholder="tucorreo@dominio.com" required>
                    </div>
                    <input type="hidden" name="frequency" value="weekly">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-paper-plane me-2"></i> Enviar suscripción
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
