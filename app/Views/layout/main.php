<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle ?? 'Panel') ?></title>

    <meta name="csrf-token" content="<?= csrf_hash() ?>">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tabulator-tables@6.3/dist/css/tabulator_bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/custom.css') ?>">

    <script>
        window.APP_BASE_URL = '<?= rtrim(base_url(), '/') ?>';
    </script>
</head>
<body class="bg-light">
    <?php $hideChrome = $hideChrome ?? false; ?>

    <?php if (!$hideChrome): ?>
        <?= $this->include('layout/header') ?>
        <div class="container-fluid">
            <div class="row">
                <aside class="col-md-3 col-lg-2 d-none d-md-block sidebar py-4">
                    <?= $this->include('layout/sidebar') ?>
                </aside>
                <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                    <?= $this->renderSection('content') ?>
                </main>
            </div>
        </div>
    <?php else: ?>
        <main class="container py-4">
            <?= $this->renderSection('content') ?>
        </main>
    <?php endif; ?>

    <?= $this->include('layout/footer') ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script defer src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/tabulator-tables@6.3/dist/js/tabulator.min.js"></script>
    <script src="<?= base_url('assets/js/tools.js') ?>"></script>
    <?php if (!empty($pageScript)): ?>
        <script src="<?= base_url('assets/js/' . $pageScript) ?>"></script>
    <?php endif; ?>
</body>
</html>
