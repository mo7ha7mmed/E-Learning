<?php
require_once __DIR__ . '/../includes/config.php';
$admin_page = 'dashboard';
$page_title = t('admin.dashboard') . ' — ' . t('brand.name');
require_once __DIR__ . '/_layout.php';

$courseCount  = (int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
$lessonCount  = (int)$pdo->query('SELECT COUNT(*) FROM lessons')->fetchColumn();
$userCount    = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$enrollCount  = (int)$pdo->query('SELECT COUNT(*) FROM enrollments')->fetchColumn();

$recentCourses = $pdo->query('SELECT * FROM courses ORDER BY created_at DESC LIMIT 5')->fetchAll();
$recentUsers   = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5')->fetchAll();
?>
<h2 class="mb-1"><?= e(t('admin.dashboard')) ?></h2>
<p class="text-muted"><?= e(t('admin.snapshot')) ?></p>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <i class="bi bi-collection-play text-primary"></i>
            <div class="stat-num"><?= $courseCount ?></div>
            <div class="stat-label"><?= e(t('admin.stat_courses')) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <i class="bi bi-list-ol text-primary"></i>
            <div class="stat-num"><?= $lessonCount ?></div>
            <div class="stat-label"><?= e(t('admin.stat_lessons')) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <i class="bi bi-people text-primary"></i>
            <div class="stat-num"><?= $userCount ?></div>
            <div class="stat-label"><?= e(t('admin.stat_users')) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <i class="bi bi-bookmark-star text-primary"></i>
            <div class="stat-num"><?= $enrollCount ?></div>
            <div class="stat-label"><?= e(t('admin.stat_enrollments')) ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border" style="border-radius: var(--radius);">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><?= e(t('admin.recent_courses')) ?></h5>
                    <a class="btn btn-sm btn-primary btn-pill" href="<?= url('admin/courses.php?action=new') ?>">
                        <i class="bi bi-plus-lg me-1"></i><?= e(t('admin.add_course')) ?>
                    </a>
                </div>
                <?php if (!$recentCourses): ?>
                    <p class="text-muted small mb-0"><?= e(t('admin.no_courses')) ?></p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-borderless mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th><?= e(t('admin.col_title')) ?></th>
                                    <th><?= e(t('admin.col_category')) ?></th>
                                    <th><?= e(t('admin.col_rating')) ?></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($recentCourses as $c): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex gap-2 align-items-center">
                                            <?php if ($c['thumbnail']): ?>
                                                <img src="<?= e($c['thumbnail']) ?>" style="width:40px;height:30px;object-fit:cover;border-radius:6px;" alt="">
                                            <?php endif; ?>
                                            <span class="fw-semibold"><?= e($c['title']) ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge text-bg-light"><?= e($c['category']) ?></span></td>
                                    <td><?= number_format((float)$c['rating'], 1) ?> ★</td>
                                    <td class="text-end">
                                        <a href="<?= url('admin/courses.php?action=edit&id=' . (int)$c['id']) ?>" class="btn btn-sm btn-ghost">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border h-100" style="border-radius: var(--radius);">
            <div class="card-body">
                <h5 class="mb-3"><?= e(t('admin.recent_users')) ?></h5>
                <?php if (!$recentUsers): ?>
                    <p class="text-muted small mb-0"><?= e(t('admin.no_users')) ?></p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($recentUsers as $u): ?>
                            <li class="d-flex gap-3 align-items-center py-2 border-bottom">
                                <span class="avatar"><?= strtoupper(substr($u['name'], 0, 1)) ?></span>
                                <div class="flex-grow-1 min-width-0">
                                    <div class="fw-semibold text-truncate"><?= e($u['name']) ?></div>
                                    <small class="text-muted text-truncate d-block"><?= e($u['email']) ?></small>
                                </div>
                                <?php if ($u['role'] === 'admin'): ?>
                                    <span class="badge text-bg-warning"><?= e(t('admin.title')) ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/_layout_end.php'; ?>
