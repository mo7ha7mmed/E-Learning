<?php
require_once __DIR__ . '/config.php';
$page_title = $page_title ?? (t('brand.name') . ' — ' . t('brand.tagline'));
$user = current_user();
$flash = pop_flash();
$lang = current_lang();
$dir  = lang_dir();
// "back" target for the language switcher = current URL
$currentUrl = $_SERVER['REQUEST_URI'] ?? '/';
?>
<!doctype html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($page_title) ?></title>

    <!-- Google Fonts: Latin (Inter / Plus Jakarta) + Arabic (Cairo / Tajawal) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&family=Cairo:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 (LTR or RTL build chosen at runtime) -->
    <?php if ($dir === 'rtl'): ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php else: ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- App stylesheet -->
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><text y='26' font-size='28'>📚</text></svg>">
</head>
<body class="lang-<?= e($lang) ?>">

<!-- ======= NAVBAR ======= -->
<nav class="navbar navbar-expand-lg sticky-top app-navbar" id="appNavbar">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('index.php') ?>">
            <span class="brand-mark"><?= $lang === 'ar' ? 'ن' : 'N' ?></span>
            <span class="brand-text"><?= e(t('brand.name')) ?></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <!-- Search -->
            <form class="d-flex flex-grow-1 mx-lg-4 my-2 my-lg-0 nav-search" role="search"
                  action="<?= url('pages/courses.php') ?>" method="get" autocomplete="off">
                <div class="input-group position-relative">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                    <input class="form-control border-start-0" type="search" name="q"
                           id="navSearchInput"
                           placeholder="<?= e(t('nav.search_placeholder')) ?>"
                           value="<?= e($_GET['q'] ?? '') ?>">
                    <div class="search-suggest" id="navSearchSuggest" hidden></div>
                </div>
            </form>

            <ul class="navbar-nav align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('pages/courses.php') ?>"><?= e(t('nav.browse')) ?></a>
                </li>

                <?php if ($user): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= url('pages/dashboard.php') ?>"><?= e(t('nav.my_learning')) ?></a>
                    </li>
                <?php endif; ?>

                <!-- Language switcher -->
                <li class="nav-item dropdown">
                    <button class="btn btn-ghost dropdown-toggle px-2" data-bs-toggle="dropdown" type="button" aria-label="<?= e(t('nav.language')) ?>">
                        <i class="bi bi-translate"></i>
                        <span class="d-none d-lg-inline ms-1"><?= e(SUPPORTED_LANGS[$lang]) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <?php foreach (SUPPORTED_LANGS as $code => $label):
                            $back = url(ltrim(preg_replace('#^.*?(/[^?]*)#', '$1', $currentUrl), '/'));
                        ?>
                            <li>
                                <a class="dropdown-item <?= $code === $lang ? 'active' : '' ?>"
                                   href="<?= url('lang.php?set=' . $code . '&back=' . urlencode($currentUrl)) ?>">
                                    <i class="bi <?= $code === $lang ? 'bi-check2' : 'bi-circle' ?> me-2"></i><?= e($label) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>

                <!-- Theme toggle -->
                <li class="nav-item">
                    <button class="btn btn-ghost theme-toggle" id="themeToggle" type="button" title="<?= e(t('nav.toggle_theme')) ?>">
                        <i class="bi bi-moon-stars"></i>
                    </button>
                </li>

                <?php if ($user): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2"
                           href="#" data-bs-toggle="dropdown">
                            <span class="avatar"><?= strtoupper(mb_substr($user['name'], 0, 1)) ?></span>
                            <span class="d-none d-lg-inline"><?= e($user['name']) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="<?= url('pages/dashboard.php') ?>"><i class="bi bi-grid me-2"></i><?= e(t('nav.dashboard')) ?></a></li>
                            <li><a class="dropdown-item" href="<?= url('pages/courses.php') ?>"><i class="bi bi-collection-play me-2"></i><?= e(t('nav.browse_courses')) ?></a></li>
                            <li><a class="dropdown-item" href="<?= url('pages/profile.php') ?>"><i class="bi bi-person me-2"></i><?= e(t('nav.profile')) ?></a></li>
                            <?php if (is_admin()): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?= url('admin/index.php') ?>"><i class="bi bi-shield-lock me-2"></i><?= e(t('nav.admin')) ?></a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i><?= e(t('nav.signout')) ?></a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= url('pages/login.php') ?>"><?= e(t('nav.signin')) ?></a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-primary btn-pill" href="<?= url('pages/register.php') ?>"><?= e(t('nav.get_started')) ?></a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Toast container for AJAX/flash notifications -->
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090" id="toastStack"></div>

<!-- Expose runtime config to JS (translations + endpoints) -->
<script>
    window.LS = {
        lang:  '<?= e($lang) ?>',
        dir:   '<?= e($dir) ?>',
        urls:  {
            search: '<?= url('api/search.php') ?>',
            course: '<?= url('pages/course.php') ?>',
        },
        t: {
            something_wrong:    '<?= e(t('toast.something_wrong')) ?>',
            lesson_complete:    '<?= e(t('toast.lesson_complete')) ?>',
            lesson_reset:       '<?= e(t('toast.lesson_reset')) ?>',
            bookmark_saved:     '<?= e(t('toast.bookmark_saved')) ?>',
            bookmark_removed:   '<?= e(t('toast.bookmark_removed')) ?>',
            notes_saved:        '<?= e(t('toast.notes_saved')) ?>',
            completed:          '<?= e(t('learn.completed')) ?>',
            mark_complete:      '<?= e(t('learn.mark_complete')) ?>',
            footer_subscribed:  '<?= e(t('footer.subscribed')) ?>',
            password_reset_off: '<?= e(t('auth.password_reset_disabled')) ?>',
        }
    };
</script>

<?php if ($flash): ?>
    <script>
        window.__INITIAL_TOAST__ = <?= json_encode($flash, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    </script>
<?php endif; ?>
