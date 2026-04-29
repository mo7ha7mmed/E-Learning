<?php
/* All POST processing happens BEFORE _layout.php to avoid headers-already-sent */
require_once __DIR__ . '/../includes/config.php';
require_admin();

$courseId = (int)($_GET['course'] ?? 0);
$course   = $courseId ? get_course($pdo, $courseId) : null;
$errors   = [];
$lesson   = ['id' => 0, 'course_id' => $courseId, 'title' => '', 'video_url' => '', 'duration' => '10:00', 'sort_order' => 0];

$editId = (int)($_GET['edit'] ?? 0);
if ($editId) {
    $existing = get_lesson($pdo, $editId);
    if ($existing) {
        $lesson   = $existing;
        $courseId = (int)$existing['course_id'];
        $course   = get_course($pdo, $courseId);
    }
}

/* ---- DELETE ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_check($_POST['csrf'] ?? null)) {
        // Remove local video file if stored locally
        $old = get_lesson($pdo, (int)$_POST['id']);
        if ($old && $old['video_url'] && !str_starts_with($old['video_url'], 'http')) {
            @unlink(__DIR__ . '/../' . ltrim($old['video_url'], '/'));
        }
        $stmt = $pdo->prepare('DELETE FROM lessons WHERE id = :id');
        $stmt->execute([':id' => (int)$_POST['id']]);
        set_flash('success', t('admin.lesson_deleted'));
    }
    redirect('admin/lessons.php' . ($courseId ? '?course=' . $courseId : ''));
}

/* ---- CREATE / UPDATE ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['create', 'update'], true)) {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = t('auth.errors.security');
    } else {
        $lesson['title']      = trim($_POST['title'] ?? '');
        $lesson['video_url']  = trim($_POST['video_url'] ?? $lesson['video_url']);
        $lesson['duration']   = trim($_POST['duration'] ?? '10:00');
        $lesson['sort_order'] = (int)($_POST['sort_order'] ?? 0);
        $lesson['course_id']  = (int)($_POST['course_id'] ?? $courseId);
        $lesson['id']         = (int)($_POST['id'] ?? 0);

        /* Handle video file upload */
        if (!empty($_FILES['video_file']['name']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../assets/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
            $ext     = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
            $allowed = ['mp4', 'webm', 'mov'];
            if (!in_array($ext, $allowed)) {
                $errors[] = t('admin.invalid_video_type');
            } else {
                $filename = 'lesson_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($_FILES['video_file']['tmp_name'], $uploadDir . $filename)) {
                    $lesson['video_url'] = url('assets/uploads/' . $filename);
                } else {
                    $errors[] = 'File upload failed. Check directory permissions.';
                }
            }
        }

        if ($lesson['title'] === '' || $lesson['video_url'] === '') {
            $errors[] = t('admin.title_video_required');
        }
        if ($lesson['course_id'] <= 0) {
            $errors[] = t('admin.course_required');
        }

        if (!$errors) {
            if ($_POST['action'] === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO lessons (course_id, title, video_url, duration, sort_order)
                     VALUES (:c, :t, :v, :d, :s)'
                );
                $stmt->execute([
                    ':c' => $lesson['course_id'], ':t' => $lesson['title'],
                    ':v' => $lesson['video_url'], ':d' => $lesson['duration'],
                    ':s' => $lesson['sort_order'],
                ]);
                set_flash('success', t('admin.lesson_added'));
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE lessons SET course_id=:c, title=:t, video_url=:v, duration=:d, sort_order=:s WHERE id=:id'
                );
                $stmt->execute([
                    ':c' => $lesson['course_id'], ':t' => $lesson['title'],
                    ':v' => $lesson['video_url'], ':d' => $lesson['duration'],
                    ':s' => $lesson['sort_order'], ':id' => $lesson['id'],
                ]);
                set_flash('success', t('admin.lesson_updated'));
            }
            redirect('admin/lessons.php?course=' . $lesson['course_id']);
        }
    }
}

/* ---- HTML output starts here ---- */
$admin_page = 'lessons';
$page_title = t('admin.lessons') . ' — ' . t('brand.name');
$allCourses = $pdo->query('SELECT id, title FROM courses ORDER BY title')->fetchAll();
$showForm   = isset($_GET['edit']) || isset($_GET['new']);
require_once __DIR__ . '/_layout.php';
?>

<?php if ($showForm):
    $isEdit = $lesson['id'] > 0; ?>

    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= url('admin/lessons.php' . ($courseId ? '?course=' . $courseId : '')) ?>" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h2 class="mb-0"><?= e(t($isEdit ? 'admin.edit_lesson' : 'admin.new_lesson')) ?></h2>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger small">
            <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="card border p-4" style="border-radius: var(--radius);">
        <input type="hidden" name="csrf"   value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
        <input type="hidden" name="id"     value="<?= (int)$lesson['id'] ?>">

        <div class="mb-3">
            <label class="form-label fw-semibold"><?= e(t('admin.col_course')) ?></label>
            <select class="form-select form-select-lg" name="course_id" required>
                <option value=""><?= e(t('admin.select_course')) ?></option>
                <?php foreach ($allCourses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"
                        <?= (int)$lesson['course_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= e($c['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold"><?= e(t('admin.lesson_title')) ?></label>
            <input type="text" class="form-control form-control-lg" name="title"
                   value="<?= e($lesson['title']) ?>" required>
        </div>

        <!-- Video URL or upload -->
        <div class="mb-3">
            <label class="form-label fw-semibold"><?= e(t('admin.video_url')) ?></label>
            <input type="url" class="form-control" name="video_url"
                   value="<?= e($lesson['video_url']) ?>"
                   placeholder="https://...">
            <?php if ($isEdit && $lesson['video_url']): ?>
                <div class="form-text">
                    <?= e(t('admin.thumbnail_keep')) ?>:
                    <code class="small"><?= e(mb_substr($lesson['video_url'], 0, 60)) ?>…</code>
                </div>
            <?php endif; ?>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold text-muted"><?= e(t('admin.video_or')) ?></label>
            <input type="file" class="form-control" name="video_file"
                   accept="video/mp4,video/webm,video/quicktime">
            <div class="form-text">MP4, WebM, MOV — replaces the URL above if chosen.</div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold"><?= e(t('admin.duration')) ?></label>
                <input type="text" class="form-control" name="duration"
                       value="<?= e($lesson['duration']) ?>"
                       placeholder="MM:SS">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold"><?= e(t('admin.sort_order')) ?></label>
                <input type="number" class="form-control" name="sort_order"
                       value="<?= (int)$lesson['sort_order'] ?>">
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary btn-pill px-4">
                <i class="bi bi-check2 me-1"></i>
                <?= e(t($isEdit ? 'admin.save_changes' : 'admin.create_lesson')) ?>
            </button>
            <a href="<?= url('admin/lessons.php' . ($courseId ? '?course=' . $courseId : '')) ?>" class="btn btn-ghost">
                <?= e(t('admin.cancel')) ?>
            </a>
        </div>
    </form>

<?php else:
    if ($courseId && $course) {
        $lessons = get_lessons($pdo, $courseId);
    } else {
        $lessons = $pdo->query(
            'SELECT l.*, c.title AS course_title FROM lessons l
             JOIN courses c ON c.id = l.course_id
             ORDER BY c.title, l.sort_order'
        )->fetchAll();
    }
?>
    <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-3">
        <div>
            <h2 class="mb-1"><?= e(t('admin.lessons')) ?></h2>
            <p class="text-muted mb-0">
                <?php if ($course): ?>
                    <?= e(t('admin.course_label')) ?> <strong><?= e($course['title']) ?></strong>
                <?php else: ?>
                    <?= e(t('admin.all_lessons_label')) ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="d-flex gap-2">
            <form class="d-flex gap-2">
                <select class="form-select" name="course" onchange="this.form.submit()">
                    <option value=""><?= e(t('admin.all_courses_label')) ?></option>
                    <?php foreach ($allCourses as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"
                            <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= e($c['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a href="?new=1<?= $courseId ? '&course=' . $courseId : '' ?>" class="btn btn-primary btn-pill">
                <i class="bi bi-plus-lg me-1"></i><?= e(t('admin.add_lesson')) ?>
            </a>
        </div>
    </div>

    <div class="card border" style="border-radius: var(--radius);">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= e(t('admin.col_title')) ?></th>
                        <?php if (!$courseId): ?>
                            <th><?= e(t('admin.col_course')) ?></th>
                        <?php endif; ?>
                        <th><?= e(t('admin.col_duration')) ?></th>
                        <th><?= e(t('admin.col_order')) ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$lessons): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5"><?= e(t('admin.no_lessons')) ?></td></tr>
                <?php else: foreach ($lessons as $i => $l): ?>
                    <tr>
                        <td class="text-muted"><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= e($l['title']) ?></td>
                        <?php if (!$courseId): ?>
                            <td><small class="text-muted"><?= e($l['course_title'] ?? '') ?></small></td>
                        <?php endif; ?>
                        <td><?= e($l['duration']) ?></td>
                        <td><?= (int)$l['sort_order'] ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-ghost" href="?edit=<?= (int)$l['id'] ?>">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="csrf"   value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id"     value="<?= (int)$l['id'] ?>">
                                <button class="btn btn-sm btn-ghost text-danger"
                                        data-confirm="<?= e(t('admin.confirm_delete_lesson')) ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/_layout_end.php'; ?>
