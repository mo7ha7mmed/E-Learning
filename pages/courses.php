<?php
require_once __DIR__ . '/../includes/config.php';

$search   = trim($_GET['q']   ?? '');
$category = trim($_GET['cat'] ?? '');

$courses    = get_courses($pdo, $search ?: null, $category ?: null);
$categories = get_categories($pdo);

// Map raw DB category names to translation keys (so the filter labels are localized)
$catLabel = function (string $raw): string {
    $map = [
        'Web Development' => 'cat.web_development',
        'Data Science'    => 'cat.data_science',
        'Design'          => 'cat.design',
        'Mobile'          => 'cat.mobile',
        'Marketing'       => 'cat.marketing',
        'Business'        => 'cat.business',
    ];
    return isset($map[$raw]) ? t($map[$raw]) : $raw;
};

$page_title = t('mp.marketplace') . ' — ' . t('brand.name');
require_once __DIR__ . '/../includes/header.php';

$count    = count($courses);
$countStr = $count === 1 ? t('mp.found_one') : t('mp.found_n', ['n' => $count]);
?>
<section class="hero" style="padding: 3rem 0 2.5rem;">
    <div class="container">
        <div class="section-eyebrow"><?= e(t('mp.marketplace')) ?></div>
        <h1 class="section-title mb-2">
            <?= $search ? e(t('mp.results_for', ['q' => $search])) : ($category ? e($catLabel($category)) : e(t('mp.all_courses'))) ?>
        </h1>
        <p class="section-sub mb-0"><?= e($countStr) ?></p>

        <form class="mt-4" method="get" action="">
            <div class="input-group input-group-lg" style="max-width: 640px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control border-start-0" name="q"
                       value="<?= e($search) ?>" placeholder="<?= e(t('mp.search_placeholder')) ?>">
                <?php if ($category): ?>
                    <input type="hidden" name="cat" value="<?= e($category) ?>">
                <?php endif; ?>
                <button class="btn btn-primary px-4" type="submit"><?= e(t('mp.search_btn')) ?></button>
            </div>
        </form>
    </div>
</section>

<section class="section pt-4">
    <div class="container">
        <!-- Filter pills -->
        <div class="filter-bar mb-4">
            <a class="filter-pill <?= $category === '' ? 'active' : '' ?>"
               href="<?= url('pages/courses.php' . ($search ? '?q=' . urlencode($search) : '')) ?>"><?= e(t('mp.all')) ?></a>
            <?php foreach ($categories as $cat): ?>
                <a class="filter-pill <?= $category === $cat ? 'active' : '' ?>"
                   href="<?= url('pages/courses.php?cat=' . urlencode($cat) . ($search ? '&q=' . urlencode($search) : '')) ?>">
                    <?= e($catLabel($cat)) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (!$courses): ?>
            <div class="empty-state">
                <i class="bi bi-search"></i>
                <h5 class="mt-3 mb-1"><?= e(t('mp.none_title')) ?></h5>
                <p class="text-muted small"><?= e(t('mp.none_sub')) ?></p>
                <a class="btn btn-outline-primary btn-pill mt-2" href="<?= url('pages/courses.php') ?>"><?= e(t('mp.clear_filters')) ?></a>
            </div>
        <?php else: ?>
            <div class="row g-3 g-md-4">
                <?php foreach ($courses as $c): ?>
                    <div class="col-12 col-sm-6 col-lg-4">
                        <?php include __DIR__ . '/../includes/course_card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
