<?php
/**
 * Reusable course card.
 * Expects $c (course array) in scope. Optional: $progressPct (int) for enrolled view.
 */
$user = current_user();
$bookmarked = ($user && isset($pdo)) ? is_bookmarked($pdo, (int)$user['id'], (int)$c['id']) : false;
?>
<div class="course-card fade-up">
    <div class="course-thumb">
        <a href="<?= url('pages/course.php?id=' . (int)$c['id']) ?>" tabindex="-1">
            <img src="<?= e($c['thumbnail'] ?: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=800') ?>"
                 alt="<?= e($c['title']) ?>" loading="lazy">
        </a>
        <span class="category-pill"><?= e($c['category']) ?></span>
        <?php if ($user): ?>
            <button class="bookmark-btn <?= $bookmarked ? 'active' : '' ?>"
                    onclick="toggleBookmark(<?= (int)$c['id'] ?>, this)"
                    data-url="<?= url('api/bookmark.php') ?>"
                    data-csrf="<?= e(csrf_token()) ?>"
                    title="<?= e(t('cd.bookmark')) ?>">
                <i class="bi <?= $bookmarked ? 'bi-bookmark-fill' : 'bi-bookmark' ?>"></i>
            </button>
        <?php endif; ?>
    </div>
    <div class="course-body">
        <a class="text-decoration-none" href="<?= url('pages/course.php?id=' . (int)$c['id']) ?>">
            <h5 class="course-title"><?= e($c['title']) ?></h5>
        </a>
        <div class="course-instructor"><i class="bi bi-person-circle me-1"></i><?= e($c['instructor']) ?></div>

        <?php if (isset($progressPct)): ?>
            <div class="mt-2">
                <div class="progress-meta">
                    <span><?= t('misc.percent_complete', ['p' => (int)$progressPct]) ?></span>
                    <a href="<?= url('pages/learn.php?course=' . (int)$c['id']) ?>" class="text-primary fw-semibold"><?= e(t('misc.continue')) ?></a>
                </div>
                <div class="progress-thin">
                    <div class="bar" style="width: <?= (int)$progressPct ?>%"></div>
                </div>
            </div>
        <?php else: ?>
            <div class="course-meta">
                <span class="d-flex align-items-center gap-1">
                    <span class="rating-num"><?= number_format((float)$c['rating'], 1) ?></span>
                    <span class="stars"><?= render_stars((float)$c['rating']) ?></span>
                </span>
                <a href="<?= url('pages/course.php?id=' . (int)$c['id']) ?>" class="small fw-semibold text-primary"><?= e(t('misc.view')) ?> →</a>
            </div>
        <?php endif; ?>
    </div>
</div>
