<?php
require_once __DIR__ . '/includes/config.php';

// Featured = top 6 latest courses
$featured = $pdo->query('SELECT * FROM courses ORDER BY rating DESC, created_at DESC LIMIT 6')->fetchAll();

$page_title = t('brand.name') . ' — ' . t('brand.tagline');
require_once __DIR__ . '/includes/header.php';
?>

<!-- ===== HERO ===== -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="hero-badge mb-3">
                    <span class="dot"></span>
                    <span><?= e(t('home.hero_badge')) ?></span>
                </div>
                <h1 class="mb-3">
                    <?= e(t('home.hero_title_a')) ?><br>
                    <span style="background: linear-gradient(90deg, var(--brand-600), #ec4899); -webkit-background-clip: text; background-clip: text; color: transparent;"><?= e(t('home.hero_title_b')) ?></span>.
                </h1>
                <p class="lead mb-4"><?= e(t('home.hero_subtitle')) ?></p>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a class="btn btn-primary btn-lg btn-pill px-4" href="<?= url('pages/courses.php') ?>">
                        <i class="bi bi-rocket-takeoff me-2"></i><?= e(t('home.cta_browse')) ?>
                    </a>
                    <?php if (!is_logged_in()): ?>
                        <a class="btn btn-outline-primary btn-lg btn-pill px-4" href="<?= url('pages/register.php') ?>">
                            <?= e(t('home.cta_start_free')) ?>
                        </a>
                    <?php else: ?>
                        <a class="btn btn-outline-primary btn-lg btn-pill px-4" href="<?= url('pages/dashboard.php') ?>">
                            <?= e(t('home.cta_continue')) ?>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="hero-stats">
                    <div>
                        <div class="num">12k+</div>
                        <div class="lab"><?= e(t('home.stat_learners')) ?></div>
                    </div>
                    <div>
                        <div class="num"><?= count($featured) >= 6 ? '100+' : count($featured) ?></div>
                        <div class="lab"><?= e(t('home.stat_courses')) ?></div>
                    </div>
                    <div>
                        <div class="num">4.8★</div>
                        <div class="lab"><?= e(t('home.stat_rating')) ?></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="position-relative">
                    <div class="hero-card">
                        <div class="ratio ratio-16x9 mb-3" style="background: var(--ink-100);">
                            <img src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=900&q=80"
                                 alt="" style="object-fit: cover;">
                        </div>
                        <div class="d-flex justify-content-between align-items-center px-2">
                            <div>
                                <h6 class="mb-1"><?= e(t('cat.web_development')) ?></h6>
                                <small class="text-muted">Sarah Chen · <?= e(t('home.hero_card_lessons', ['n' => 12])) ?></small>
                            </div>
                            <span class="badge rounded-pill bg-primary-subtle text-primary px-3 py-2"><?= e(t('home.hero_card_watch')) ?></span>
                        </div>
                    </div>
                    <div class="hero-floater f1 d-none d-md-flex">
                        <i class="bi bi-trophy"></i>
                        <div>
                            <div class="small fw-bold"><?= e(t('home.floater_cert')) ?></div>
                            <small class="text-muted"><?= e(t('home.floater_cert_sub')) ?></small>
                        </div>
                    </div>
                    <div class="hero-floater f2 d-none d-md-flex">
                        <i class="bi bi-graph-up-arrow"></i>
                        <div>
                            <div class="small fw-bold"><?= e(t('home.floater_growth')) ?></div>
                            <small class="text-muted"><?= e(t('home.floater_growth_sub')) ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== CATEGORIES ===== -->
<section class="section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
            <div>
                <div class="section-eyebrow"><?= e(t('home.cat_eyebrow')) ?></div>
                <h2 class="section-title"><?= e(t('home.cat_title')) ?></h2>
                <p class="section-sub mb-0"><?= e(t('home.cat_sub')) ?></p>
            </div>
            <a href="<?= url('pages/courses.php') ?>" class="btn btn-ghost"><?= e(t('home.view_all')) ?> <i class="bi bi-arrow-right ms-1"></i></a>
        </div>

        <div class="row g-3 g-md-4">
            <?php
            // Each entry: [translation key for name, icon, gradient class, key for description, raw category name used in DB filter]
            $cats = [
                ['cat.web_development', 'bi-code-slash', 'c1', 'cat.web_development_d', 'Web Development'],
                ['cat.data_science',    'bi-bar-chart',  'c2', 'cat.data_science_d',    'Data Science'],
                ['cat.design',          'bi-palette',    'c3', 'cat.design_d',          'Design'],
                ['cat.mobile',          'bi-phone',      'c4', 'cat.mobile_d',          'Mobile'],
                ['cat.marketing',       'bi-megaphone',  'c5', 'cat.marketing_d',       'Marketing'],
                ['cat.business',        'bi-briefcase',  'c6', 'cat.business_d',        'Business'],
            ];
            foreach ($cats as [$nameKey, $icon, $cls, $descKey, $rawCat]): ?>
                <div class="col-6 col-md-4 col-lg-2">
                    <a class="cat-card fade-up" href="<?= url('pages/courses.php?cat=' . urlencode($rawCat)) ?>">
                        <span class="cat-icon <?= $cls ?>"><i class="bi <?= $icon ?>"></i></span>
                        <h6><?= e(t($nameKey)) ?></h6>
                        <div class="small-muted"><?= e(t($descKey)) ?></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== FEATURED COURSES ===== -->
<section class="section pt-0">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
            <div>
                <div class="section-eyebrow"><?= e(t('home.featured_eyebrow')) ?></div>
                <h2 class="section-title"><?= e(t('home.featured_title')) ?></h2>
                <p class="section-sub mb-0"><?= e(t('home.featured_sub')) ?></p>
            </div>
            <a href="<?= url('pages/courses.php') ?>" class="btn btn-ghost"><?= e(t('home.all_courses')) ?> <i class="bi bi-arrow-right ms-1"></i></a>
        </div>

        <div class="row g-3 g-md-4">
            <?php foreach ($featured as $c): ?>
                <div class="col-12 col-sm-6 col-lg-4">
                    <?php include __DIR__ . '/includes/course_card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== VALUE PROPS ===== -->
<section class="section bg-surface">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <div class="section-eyebrow"><?= e(t('home.value_eyebrow')) ?></div>
                <h2 class="section-title mb-3"><?= e(t('home.value_title')) ?></h2>
                <p class="text-muted"><?= e(t('home.value_sub')) ?></p>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    <?php
                    $features = [
                        ['bi-collection-play',  'home.value_1_t', 'home.value_1_d'],
                        ['bi-lightning-charge', 'home.value_2_t', 'home.value_2_d'],
                        ['bi-people',           'home.value_3_t', 'home.value_3_d'],
                        ['bi-patch-check',      'home.value_4_t', 'home.value_4_d'],
                    ];
                    foreach ($features as [$ic, $tk, $dk]): ?>
                        <div class="col-md-6">
                            <div class="p-4 h-100 border rounded-4 bg-soft">
                                <i class="bi <?= $ic ?>" style="font-size:1.7rem;color:var(--brand-600)"></i>
                                <h6 class="mt-2 mb-1 fw-bold"><?= e(t($tk)) ?></h6>
                                <p class="small text-muted mb-0"><?= e(t($dk)) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== CTA ===== -->
<section class="section">
    <div class="container">
        <div class="p-4 p-md-5 rounded-4 text-center text-white"
             style="background: linear-gradient(135deg, var(--brand-700), var(--brand-500)); position: relative; overflow: hidden;">
            <h2 class="display-6 mb-3 text-white"><?= e(t('home.cta_ready')) ?></h2>
            <p class="lead opacity-75 mb-4 mx-auto" style="max-width: 600px;">
                <?= e(t('home.cta_ready_sub')) ?>
            </p>
            <a href="<?= url(is_logged_in() ? 'pages/courses.php' : 'pages/register.php') ?>"
               class="btn btn-light btn-lg btn-pill px-4 fw-bold text-primary">
                <?= is_logged_in() ? e(t('home.cta_browse')) : e(t('home.cta_get_started')) ?>
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
