<?php
require_once __DIR__ . '/../includes/config.php';

$id = (int)($_GET['id'] ?? 0);
$course = $id ? get_course($pdo, $id) : null;
if (!$course) {
    http_response_code(404);
    set_flash('error', 'Course not found.');
    redirect('pages/courses.php');
}
$lessons = get_lessons($pdo, $id);
$user    = current_user();
$enrolled = $user ? is_enrolled($pdo, (int)$user['id'], $id) : false;
$bookmarked = $user ? is_bookmarked($pdo, (int)$user['id'], $id) : false;

[$done, $total, $pct] = $user ? course_progress($pdo, (int)$user['id'], $id) : [0, count($lessons), 0];

// Handle enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enroll') {
    if (!$user) redirect('pages/login.php');
    if (csrf_check($_POST['csrf'] ?? null)) {
        enroll_user($pdo, (int)$user['id'], $id);
        set_flash('success', t('cd.continue'));
        redirect('pages/learn.php?course=' . $id);
    }
}

$totalDuration = 0;
foreach ($lessons as $l) {
    if (preg_match('/(\d+):(\d+)/', $l['duration'], $m)) {
        $totalDuration += ((int)$m[1]) * 60 + (int)$m[2];
    }
}
$hours = (int)floor($totalDuration / 3600);
$mins  = (int)floor(($totalDuration % 3600) / 60);
$durationLabel = $hours
    ? t('cd.duration_h_m', ['h' => $hours, 'm' => $mins])
    : t('cd.duration_m',   ['m' => $mins]);

$page_title = e($course['title']) . ' — ' . t('brand.name');
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== Course header ===== -->
<section class="hero" style="padding: 3rem 0;">
    <div class="container">
        <div class="row g-4 align-items-start">
            <div class="col-lg-7">
                <a href="<?= url('pages/courses.php?cat=' . urlencode($course['category'])) ?>" class="badge text-bg-light border mb-3"><?= e($course['category']) ?></a>
                <h1 class="mb-3" style="font-size: clamp(1.8rem, 3vw, 2.6rem);"><?= e($course['title']) ?></h1>
                <p class="lead text-muted mb-3"><?= e($course['description']) ?></p>

                <div class="d-flex flex-wrap gap-3 align-items-center mb-3">
                    <span class="d-flex align-items-center gap-1">
                        <span class="rating-num"><?= number_format((float)$course['rating'], 1) ?></span>
                        <span class="stars"><?= render_stars((float)$course['rating']) ?></span>
                    </span>
                    <span class="text-muted small"><i class="bi bi-people me-1"></i><?= e(t('cd.students')) ?></span>
                    <span class="text-muted small"><i class="bi bi-collection-play me-1"></i><?= e(t('cd.lessons_n', ['n' => count($lessons)])) ?></span>
                    <?php if ($totalDuration): ?>
                        <span class="text-muted small"><i class="bi bi-clock me-1"></i><?= e($durationLabel) ?></span>
                    <?php endif; ?>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <span class="avatar"><?= strtoupper(mb_substr($course['instructor'], 0, 1)) ?></span>
                    <div>
                        <div class="fw-semibold small"><?= e(t('cd.instructor')) ?></div>
                        <div class="text-muted small"><?= e($course['instructor']) ?></div>
                    </div>
                </div>
            </div>

            <!-- Sticky enroll card -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-lg" style="border-radius: var(--radius-lg);">
                    <div class="ratio ratio-16x9" style="border-radius: var(--radius-lg) var(--radius-lg) 0 0; overflow: hidden;">
                        <img src="<?= e($course['thumbnail']) ?>" alt="" style="object-fit: cover;">
                    </div>
                    <div class="card-body p-4">
                        <?php if ($enrolled): ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-semibold"><?= e(t('cd.your_progress')) ?></span>
                                    <span class="text-primary"><?= $pct ?>%</span>
                                </div>
                                <div class="progress-thin"><div class="bar" style="width: <?= $pct ?>%"></div></div>
                                <small class="text-muted"><?= e(t('cd.progress_done', ['done' => $done, 'total' => $total])) ?></small>
                            </div>
                            <a href="<?= url('pages/learn.php?course=' . $id) ?>" class="btn btn-primary btn-lg w-100 btn-pill">
                                <i class="bi bi-play-circle me-2"></i><?= $pct > 0 ? e(t('cd.continue')) : e(t('cd.start')) ?>
                            </a>
                        <?php else: ?>
                            <h4 class="mb-1"><?= e(t('cd.free')) ?></h4>
                            <p class="text-muted small mb-3"><?= e(t('cd.lifetime')) ?></p>
                            <?php if ($user): ?>
                                <form method="post">
                                    <input type="hidden" name="csrf"   value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="enroll">
                                    <button type="submit" class="btn btn-primary btn-lg w-100 btn-pill mb-2">
                                        <i class="bi bi-bookmark-plus me-2"></i><?= e(t('cd.enroll')) ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="<?= url('pages/login.php') ?>" class="btn btn-primary btn-lg w-100 btn-pill mb-2">
                                    <?= e(t('cd.signin_to_enroll')) ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($user): ?>
                                <button class="btn btn-outline-primary w-100 btn-pill bookmark-toggle <?= $bookmarked ? 'active' : '' ?>"
                                        onclick="toggleBookmark(<?= $id ?>, this)"
                                        data-url="<?= url('api/bookmark.php') ?>"
                                        data-csrf="<?= e(csrf_token()) ?>">
                                    <i class="bi <?= $bookmarked ? 'bi-bookmark-fill' : 'bi-bookmark' ?> me-2"></i>
                                    <?= $bookmarked ? e(t('cd.bookmarked')) : e(t('cd.bookmark')) ?>
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>

                        <ul class="list-unstyled small text-muted mt-3 mb-0">
                            <li class="mb-1"><i class="bi bi-check2 text-success me-2"></i><?= e(t('cd.perk_1')) ?></li>
                            <li class="mb-1"><i class="bi bi-check2 text-success me-2"></i><?= e(t('cd.perk_2')) ?></li>
                            <li><i class="bi bi-check2 text-success me-2"></i><?= e(t('cd.perk_3')) ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== Curriculum ===== -->
<section class="section pt-0">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <h3 class="mb-3"><?= e(t('cd.what_youll_learn')) ?></h3>
                <div class="row g-3 mb-5">
                    <?php
                    $points = ['cd.point_1','cd.point_2','cd.point_3','cd.point_4','cd.point_5','cd.point_6'];
                    foreach ($points as $pk): ?>
                        <div class="col-md-6">
                            <div class="d-flex gap-2"><i class="bi bi-check-circle-fill text-success mt-1"></i><span><?= e(t($pk)) ?></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h3 class="mb-3"><?= e(t('cd.curriculum')) ?></h3>
                <div class="card border" style="border-radius: var(--radius); overflow: hidden;">
                    <?php if (!$lessons): ?>
                        <div class="p-4 text-muted small"><?= e(t('cd.no_lessons')) ?></div>
                    <?php else: foreach ($lessons as $i => $l): ?>
                        <div class="d-flex align-items-center gap-3 p-3 <?= $i ? 'border-top' : '' ?>">
                            <span class="badge text-bg-light"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <div class="flex-grow-1">
                                <div class="fw-semibold"><?= e($l['title']) ?></div>
                                <small class="text-muted"><i class="bi bi-play-circle me-1"></i><?= e($l['duration']) ?></small>
                            </div>
                            <?php if ($enrolled): ?>
                                <a class="btn btn-sm btn-ghost" href="<?= url('pages/learn.php?course=' . $id . '&lesson=' . (int)$l['id']) ?>"><?= e(t('cd.watch')) ?></a>
                            <?php else: ?>
                                <i class="bi bi-lock text-muted"></i>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <h3 class="mb-3"><?= e(t('cd.about_instructor')) ?></h3>
                <div class="card border p-4" style="border-radius: var(--radius);">
                    <div class="d-flex gap-3 align-items-center">
                        <span class="avatar" style="width: 56px; height: 56px; font-size: 1.25rem;">
                            <?= strtoupper(mb_substr($course['instructor'], 0, 1)) ?>
                        </span>
                        <div>
                            <div class="fw-bold"><?= e($course['instructor']) ?></div>
                            <small class="text-muted"><?= e(t('cd.instructor_role')) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small mt-3 mb-0"><?= e(t('cd.instructor_bio')) ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
