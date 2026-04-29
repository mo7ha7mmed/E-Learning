<?php
require_once __DIR__ . '/../includes/config.php';
require_login();

$user = current_user();
$tab  = $_GET['tab'] ?? 'learning';

$enrolled  = get_enrolled_courses($pdo, (int)$user['id']);
$bookmarks = get_bookmarked_courses($pdo, (int)$user['id']);

$progressMap = [];
foreach ($enrolled as $c) {
    [$d, $t, $p] = course_progress($pdo, (int)$user['id'], (int)$c['id']);
    $progressMap[(int)$c['id']] = ['done' => $d, 'total' => $t, 'pct' => $p];
}

$totalCourses     = count($enrolled);
$completedCourses = count(array_filter($progressMap, fn($p) => $p['pct'] === 100));
$totalLessonsDone = array_sum(array_column($progressMap, 'done'));
$inProgress       = count(array_filter($progressMap, fn($p) => $p['pct'] > 0 && $p['pct'] < 100));

$continueCourse = null;
foreach ($enrolled as $c) {
    $p = $progressMap[(int)$c['id']]['pct'];
    if ($p > 0 && $p < 100) { $continueCourse = $c; break; }
}
if (!$continueCourse && $enrolled) $continueCourse = $enrolled[0];

$page_title = t('nav.my_learning') . ' — ' . t('brand.name');
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="dash-shell">

        <!-- Sidebar -->
        <aside class="dash-side">
            <div class="d-flex align-items-center gap-2 px-2 mb-2">
                <span class="avatar" style="width:40px;height:40px;font-size:1rem;">
                    <?= strtoupper(mb_substr($user['name'], 0, 1)) ?>
                </span>
                <div class="small">
                    <div class="fw-bold"><?= e($user['name']) ?></div>
                    <div class="text-muted" style="font-size:.78rem;"><?= e($user['email']) ?></div>
                </div>
            </div>
            <hr class="my-2">
            <div class="group-label"><?= e(t('dash.group_learn')) ?></div>
            <a class="<?= $tab === 'learning'  ? 'active' : '' ?>"  href="?tab=learning"><i class="bi bi-collection-play"></i> <?= e(t('dash.my_courses_short')) ?></a>
            <a class="<?= $tab === 'bookmarks' ? 'active' : '' ?>" href="?tab=bookmarks"><i class="bi bi-bookmark"></i> <?= e(t('dash.section_bookmarks')) ?></a>
            <a class="<?= $tab === 'stats'     ? 'active' : '' ?>"  href="?tab=stats"><i class="bi bi-bar-chart"></i> <?= e(t('dash.section_stats')) ?></a>
            <div class="group-label"><?= e(t('dash.group_discover')) ?></div>
            <a href="<?= url('pages/courses.php') ?>"><i class="bi bi-compass"></i> <?= e(t('dash.browse_btn')) ?></a>
            <div class="group-label"><?= e(t('dash.group_account')) ?></div>
            <a href="<?= url('pages/profile.php') ?>"><i class="bi bi-person"></i> <?= e(t('nav.profile')) ?></a>
            <?php if (is_admin()): ?>
                <hr class="my-2">
                <div class="group-label"><?= e(t('dash.group_admin')) ?></div>
                <a href="<?= url('admin/index.php') ?>"><i class="bi bi-shield-lock"></i> <?= e(t('nav.admin')) ?></a>
            <?php endif; ?>
            <hr class="my-2">
            <a class="text-danger" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right"></i> <?= e(t('nav.signout')) ?></a>
        </aside>

        <!-- Main -->
        <main class="dash-main">
            <!-- Welcome banner -->
            <div class="p-4 p-md-5 mb-4 rounded-4 text-white position-relative overflow-hidden"
                 style="background: linear-gradient(135deg, var(--brand-700), var(--brand-500));">
                <div class="row align-items-center g-3">
                    <div class="col-md-7">
                        <small class="text-uppercase opacity-75 fw-bold" style="letter-spacing:.12em;"><?= e(t('dash.welcome_back')) ?></small>
                        <h2 class="text-white mb-2 mt-1"><?= t('dash.hi', ['name' => e(explode(' ', $user['name'])[0])]) ?></h2>
                        <p class="opacity-75 mb-3">
                            <?= $continueCourse ? t('dash.continue_in', ['title' => e($continueCourse['title'])]) : e(t('dash.ready_today')) ?>
                        </p>
                        <?php if ($continueCourse): ?>
                            <a href="<?= url('pages/learn.php?course=' . (int)$continueCourse['id']) ?>"
                               class="btn btn-light btn-pill fw-bold text-primary px-4">
                                <i class="bi bi-play-fill"></i> <?= e(t('dash.continue_btn')) ?>
                            </a>
                        <?php else: ?>
                            <a href="<?= url('pages/courses.php') ?>"
                               class="btn btn-light btn-pill fw-bold text-primary px-4">
                                <i class="bi bi-compass"></i> <?= e(t('dash.browse_btn')) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-5 d-none d-md-block">
                        <div class="row g-2">
                            <?php
                            $cards = [
                                [t('dash.stat_enrolled'),     $totalCourses,      'bi-collection-play'],
                                [t('dash.stat_completed'),    $completedCourses,  'bi-trophy'],
                                [t('dash.stat_in_progress'),  $inProgress,        'bi-hourglass-split'],
                                [t('dash.stat_lessons_done'), $totalLessonsDone,  'bi-check2-all'],
                            ];
                            foreach ($cards as [$lab, $val, $ic]): ?>
                                <div class="col-6">
                                    <div class="p-3 rounded-3" style="background: rgba(255,255,255,.13); backdrop-filter: blur(6px);">
                                        <i class="bi <?= $ic ?> opacity-75"></i>
                                        <div class="fw-bold" style="font-size:1.4rem;"><?= (int)$val ?></div>
                                        <small class="opacity-75"><?= e($lab) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($tab === 'bookmarks'): ?>
                <h3 class="mb-3"><?= e(t('dash.section_bookmarks')) ?></h3>
                <?php if (!$bookmarks): ?>
                    <div class="empty-state">
                        <i class="bi bi-bookmark"></i>
                        <h5 class="mt-3 mb-1"><?= e(t('dash.empty_bookmarks_t')) ?></h5>
                        <p class="text-muted small"><?= e(t('dash.empty_bookmarks_s')) ?></p>
                        <a class="btn btn-outline-primary btn-pill mt-2" href="<?= url('pages/courses.php') ?>"><?= e(t('dash.browse_btn')) ?></a>
                    </div>
                <?php else: ?>
                    <div class="row g-3 g-md-4">
                        <?php foreach ($bookmarks as $c): ?>
                            <div class="col-12 col-sm-6 col-lg-4">
                                <?php include __DIR__ . '/../includes/course_card.php'; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($tab === 'stats'): ?>
                <h3 class="mb-3"><?= e(t('dash.section_stats')) ?></h3>
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-num"><?= $totalCourses ?></div><div class="stat-label"><?= e(t('dash.stat_total_enrolled')) ?></div></div></div>
                    <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-num"><?= $completedCourses ?></div><div class="stat-label"><?= e(t('dash.stat_completed')) ?></div></div></div>
                    <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-num"><?= $inProgress ?></div><div class="stat-label"><?= e(t('dash.stat_in_progress')) ?></div></div></div>
                    <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-num"><?= $totalLessonsDone ?></div><div class="stat-label"><?= e(t('dash.stat_lessons_completed')) ?></div></div></div>
                </div>

                <h5 class="mb-3"><?= e(t('dash.per_course_progress')) ?></h5>
                <div class="card border" style="border-radius: var(--radius);">
                    <?php if (!$enrolled): ?>
                        <div class="p-4 text-muted"><?= e(t('dash.no_courses_enrolled')) ?></div>
                    <?php else: foreach ($enrolled as $i => $c):
                        $p = $progressMap[(int)$c['id']]; ?>
                        <div class="d-flex align-items-center gap-3 p-3 <?= $i ? 'border-top' : '' ?>">
                            <img src="<?= e($c['thumbnail']) ?>" alt="" style="width:60px;height:42px;object-fit:cover;border-radius:8px;">
                            <div class="flex-grow-1 min-width-0">
                                <div class="fw-semibold text-truncate"><?= e($c['title']) ?></div>
                                <div class="progress-thin mt-1"><div class="bar" style="width: <?= $p['pct'] ?>%"></div></div>
                            </div>
                            <div class="text-end" style="min-width:80px;">
                                <div class="fw-bold"><?= $p['pct'] ?>%</div>
                                <small class="text-muted"><?= $p['done'] ?>/<?= $p['total'] ?></small>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>

            <?php else: /* learning tab */ ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="mb-0"><?= e(t('dash.section_my_courses')) ?></h3>
                    <a class="btn btn-outline-primary btn-pill btn-sm" href="<?= url('pages/courses.php') ?>">
                        <i class="bi bi-plus-lg me-1"></i><?= e(t('dash.find_more')) ?>
                    </a>
                </div>

                <?php if (!$enrolled): ?>
                    <div class="empty-state">
                        <i class="bi bi-collection-play"></i>
                        <h5 class="mt-3 mb-1"><?= e(t('dash.empty_courses_t')) ?></h5>
                        <p class="text-muted small"><?= e(t('dash.empty_courses_s')) ?></p>
                        <a class="btn btn-primary btn-pill mt-2" href="<?= url('pages/courses.php') ?>"><?= e(t('dash.empty_courses_btn')) ?></a>
                    </div>
                <?php else: ?>
                    <div class="row g-3 g-md-4">
                        <?php foreach ($enrolled as $c):
                            $progressPct = $progressMap[(int)$c['id']]['pct']; ?>
                            <div class="col-12 col-sm-6 col-lg-4">
                                <?php include __DIR__ . '/../includes/course_card.php'; ?>
                            </div>
                        <?php endforeach; unset($progressPct); ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
