<?php
require_once __DIR__ . '/../includes/config.php';
require_login();

$courseId = (int)($_GET['course'] ?? 0);
$course   = $courseId ? get_course($pdo, $courseId) : null;
if (!$course) {
    set_flash('error', 'Course not found.');
    redirect('pages/courses.php');
}

$user = current_user();
// Auto-enroll on first visit so the learning experience is frictionless
if (!is_enrolled($pdo, (int)$user['id'], $courseId)) {
    enroll_user($pdo, (int)$user['id'], $courseId);
}

$lessons = get_lessons($pdo, $courseId);
if (!$lessons) {
    set_flash('warning', t('cd.no_lessons'));
    redirect('pages/course.php?id=' . $courseId);
}

// Determine current lesson index
$currentId = (int)($_GET['lesson'] ?? 0);
$currentIndex = 0;
foreach ($lessons as $i => $l) { if ((int)$l['id'] === $currentId) { $currentIndex = $i; break; } }
$current = $lessons[$currentIndex];
$prev    = $currentIndex > 0                   ? $lessons[$currentIndex - 1] : null;
$next    = $currentIndex < count($lessons) - 1 ? $lessons[$currentIndex + 1] : null;

[$done, $total, $pct] = course_progress($pdo, (int)$user['id'], $courseId);
$completedSet = [];
$stmt = $pdo->prepare(
    'SELECT lesson_id FROM progress p
     JOIN lessons l ON l.id = p.lesson_id
     WHERE l.course_id = :c AND p.user_id = :u AND p.completed = 1'
);
$stmt->execute([':c' => $courseId, ':u' => $user['id']]);
foreach ($stmt->fetchAll() as $r) { $completedSet[(int)$r['lesson_id']] = true; }
$isCompleted = isset($completedSet[(int)$current['id']]);

$page_title = e($current['title']) . ' — ' . e($course['title']);
require_once __DIR__ . '/../includes/header.php';
?>
<section class="learn-shell">

    <div class="learn-main">
        <div class="d-flex align-items-center gap-2 mb-3">
            <a href="<?= url('pages/course.php?id=' . $courseId) ?>" class="btn btn-ghost btn-sm">
                <i class="bi bi-arrow-left me-1"></i><?= e(t('learn.course')) ?>
            </a>
            <span class="text-muted small">/</span>
            <small class="text-muted text-truncate"><?= e($course['title']) ?></small>
        </div>

        <h2 class="h3 mb-3"><?= e($current['title']) ?></h2>

        <div class="player-frame mb-4">
            <video id="lessonPlayer" controls preload="metadata" poster="<?= e($course['thumbnail']) ?>">
                <source src="<?= e($current['video_url']) ?>" type="video/mp4">
                Your browser does not support video playback.
            </video>
        </div>

        <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between mb-2">
            <div>
                <div class="small text-muted mb-1">
                    <span id="courseProgressLabel"><?= e(t('learn.progress_label', ['done' => $done, 'total' => $total, 'pct' => $pct])) ?></span>
                </div>
                <div class="progress-thin" style="width: 280px;">
                    <div class="bar" id="courseProgressBar" style="width: <?= $pct ?>%"></div>
                </div>
            </div>

            <div class="d-flex gap-2 align-items-center">
                <label class="auto-advance" title="<?= e(t('learn.auto_advance')) ?>">
                    <input type="checkbox" id="autoAdvanceToggle">
                    <i class="bi bi-fast-forward-fill"></i>
                    <span><?= e(t('learn.auto_advance')) ?></span>
                </label>

                <button class="btn btn-pill <?= $isCompleted ? 'btn-outline-primary' : 'btn-primary' ?>" id="markCompleteBtn"
                        onclick="toggleLessonComplete(<?= (int)$current['id'] ?>, this)"
                        data-url="<?= url('api/progress.php') ?>"
                        data-csrf="<?= e(csrf_token()) ?>">
                    <i class="bi <?= $isCompleted ? 'bi-check2-circle' : 'bi-circle' ?> me-2"></i>
                    <?= $isCompleted ? e(t('learn.completed')) : e(t('learn.mark_complete')) ?>
                </button>
            </div>
        </div>

        <!-- Prev / Next lesson -->
        <div class="lesson-nav">
            <?php if ($prev): ?>
                <a class="nav-card" href="<?= url('pages/learn.php?course=' . $courseId . '&lesson=' . (int)$prev['id']) ?>">
                    <i class="bi bi-arrow-left fs-4"></i>
                    <div class="min-width-0">
                        <div class="lab"><?= e(t('learn.previous')) ?></div>
                        <div class="ttl"><?= e($prev['title']) ?></div>
                    </div>
                </a>
            <?php else: ?>
                <span class="nav-card disabled">
                    <i class="bi bi-arrow-left fs-4"></i>
                    <div class="min-width-0">
                        <div class="lab"><?= e(t('learn.previous')) ?></div>
                        <div class="ttl">—</div>
                    </div>
                </span>
            <?php endif; ?>

            <?php if ($next): ?>
                <a class="nav-card next" href="<?= url('pages/learn.php?course=' . $courseId . '&lesson=' . (int)$next['id']) ?>" id="nextLessonLink">
                    <i class="bi bi-arrow-right fs-4"></i>
                    <div class="min-width-0">
                        <div class="lab"><?= e(t('learn.next')) ?></div>
                        <div class="ttl"><?= e($next['title']) ?></div>
                    </div>
                </a>
            <?php else: ?>
                <span class="nav-card next disabled">
                    <i class="bi bi-arrow-right fs-4"></i>
                    <div class="min-width-0">
                        <div class="lab"><?= e(t('learn.next')) ?></div>
                        <div class="ttl">—</div>
                    </div>
                </span>
            <?php endif; ?>
        </div>

        <ul class="nav nav-tabs mt-4 mb-3" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-overview"><?= e(t('learn.tab_overview')) ?></button></li>
            <li class="nav-item"><button class="nav-link"        data-bs-toggle="tab" data-bs-target="#tab-notes"><?= e(t('learn.tab_notes')) ?></button></li>
            <li class="nav-item"><button class="nav-link"        data-bs-toggle="tab" data-bs-target="#tab-resources"><?= e(t('learn.tab_resources')) ?></button></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="tab-overview">
                <p class="text-muted"><?= t('learn.overview_text', ['title' => e($current['title'])]) ?></p>
                <p class="text-muted"><?= t('learn.tip') ?></p>
            </div>
            <div class="tab-pane fade" id="tab-notes">
                <textarea class="form-control" rows="6" id="lessonNotes"
                          data-key="ls-notes-<?= (int)$user['id'] ?>-<?= (int)$current['id'] ?>"
                          placeholder="<?= e(t('learn.notes_placeholder')) ?>"></textarea>
                <small class="text-muted"><?= e(t('learn.notes_saved_local')) ?></small>
            </div>
            <div class="tab-pane fade" id="tab-resources">
                <ul class="list-unstyled small mb-0">
                    <li class="mb-2"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i><?= e(t('learn.handout')) ?></li>
                    <li class="mb-2"><i class="bi bi-link-45deg me-2 text-primary"></i><?= e(t('learn.external_ref')) ?></li>
                </ul>
            </div>
        </div>
    </div>

    <aside class="learn-side">
        <div class="group-head d-flex justify-content-between align-items-center">
            <div><?= e(t('learn.course_content')) ?></div>
            <small class="text-muted fw-normal"><?= e(t('learn.lessons_count', ['n' => count($lessons)])) ?></small>
        </div>
        <div class="lesson-list">
            <?php foreach ($lessons as $i => $l):
                $isDone   = !empty($completedSet[(int)$l['id']]);
                $isActive = (int)$l['id'] === (int)$current['id'];
            ?>
                <a class="lesson-row <?= $isActive ? 'active' : '' ?> <?= $isDone ? 'done' : '' ?>"
                   data-lesson-id="<?= (int)$l['id'] ?>"
                   href="<?= url('pages/learn.php?course=' . $courseId . '&lesson=' . (int)$l['id']) ?>">
                    <span class="check"><i class="bi bi-check"></i></span>
                    <div class="meta">
                        <p class="lesson-title"><?= ($i + 1) . '. ' . e($l['title']) ?></p>
                        <span class="lesson-time"><i class="bi bi-clock"></i> <?= e($l['duration']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </aside>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
