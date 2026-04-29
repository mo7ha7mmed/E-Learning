<?php
require_once __DIR__ . '/includes/config.php';
http_response_code(404);
$page_title = t('e404.title') . ' — ' . t('brand.name');
require_once __DIR__ . '/includes/header.php';
?>
<div class="container d-flex align-items-center justify-content-center" style="min-height:60vh;">
    <div class="text-center fade-up">
        <div style="font-size:7rem;line-height:1;font-weight:800;
                    background:var(--grad);-webkit-background-clip:text;
                    -webkit-text-fill-color:transparent;background-clip:text;">
            404
        </div>
        <h2 class="mt-2 mb-3"><?= e(t('e404.title')) ?></h2>
        <p class="text-muted mb-4" style="max-width:420px;margin:0 auto;">
            <?= e(t('e404.sub')) ?>
        </p>
        <div class="d-flex gap-3 justify-content-center flex-wrap">
            <a href="<?= url('index.php') ?>" class="btn btn-primary btn-pill px-4">
                <i class="bi bi-house me-2"></i><?= e(t('e404.go_home')) ?>
            </a>
            <a href="<?= url('pages/courses.php') ?>" class="btn btn-outline-secondary btn-pill px-4">
                <i class="bi bi-grid me-2"></i><?= e(t('e404.browse')) ?>
            </a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
