<?php
/* All POST processing happens BEFORE _layout.php to avoid headers-already-sent */
require_once __DIR__ . '/../includes/config.php';
require_admin();

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];
$course = ['id' => 0, 'title' => '', 'description' => '', 'thumbnail' => '', 'category' => '', 'instructor' => '', 'rating' => 4.5];

if ($action === 'edit' && $id) {
    $existing = get_course($pdo, $id);
    if ($existing) $course = $existing;
}

/* ---- DELETE ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_check($_POST['csrf'] ?? null)) {
        // Delete old uploaded thumbnail if local
        $old = get_course($pdo, (int)$_POST['id']);
        if ($old && $old['thumbnail'] && !str_starts_with($old['thumbnail'], 'http')) {
            @unlink(__DIR__ . '/../' . ltrim($old['thumbnail'], '/'));
        }
        $stmt = $pdo->prepare('DELETE FROM courses WHERE id = :id');
        $stmt->execute([':id' => (int)$_POST['id']]);
        set_flash('success', t('admin.course_deleted'));
    }
    redirect('admin/courses.php');
}

/* ---- CREATE / UPDATE ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['create', 'update'], true)) {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = t('auth.errors.security');
    } else {
        $course['title']       = trim($_POST['title'] ?? '');
        $course['description'] = trim($_POST['description'] ?? '');
        $course['thumbnail']   = trim($_POST['thumbnail'] ?? $course['thumbnail']);
        $course['category']    = trim($_POST['category'] ?? 'General');
        $course['instructor']  = trim($_POST['instructor'] ?? 'Anonymous');
        $course['rating']      = (float)($_POST['rating'] ?? 4.5);
        $course['id']          = (int)($_POST['id'] ?? 0);

        /* Handle thumbnail file upload */
        if (!empty($_FILES['thumbnail_file']['name']) && $_FILES['thumbnail_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../assets/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
            $ext     = strtolower(pathinfo($_FILES['thumbnail_file']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (!in_array($ext, $allowed)) {
                $errors[] = t('admin.invalid_image_type');
            } else {
                $filename = 'course_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($_FILES['thumbnail_file']['tmp_name'], $uploadDir . $filename)) {
                    $course['thumbnail'] = url('assets/uploads/' . $filename);
                } else {
                    $errors[] = 'File upload failed. Check directory permissions.';
                }
            }
        }

        if ($course['title'] === '' || $course['description'] === '') {
            $errors[] = t('admin.title_desc_required');
        }

        if (!$errors) {
            if ($_POST['action'] === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO courses (title, description, thumbnail, category, instructor, rating)
                     VALUES (:t, :d, :th, :c, :i, :r)'
                );
                $stmt->execute([
                    ':t' => $course['title'], ':d' => $course['description'],
                    ':th' => $course['thumbnail'], ':c' => $course['category'],
                    ':i' => $course['instructor'], ':r' => $course['rating'],
                ]);
                set_flash('success', t('admin.course_created'));
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE courses SET title=:t, description=:d, thumbnail=:th, category=:c, instructor=:i, rating=:r WHERE id=:id'
                );
                $stmt->execute([
                    ':t' => $course['title'], ':d' => $course['description'],
                    ':th' => $course['thumbnail'], ':c' => $course['category'],
                    ':i' => $course['instructor'], ':r' => $course['rating'],
                    ':id' => $course['id'],
                ]);
                set_flash('success', t('admin.course_updated'));
            }
            redirect('admin/courses.php');
        }
    }
}

/* ---- HTML output starts here ---- */
$admin_page = 'courses';
$page_title = t('admin.courses') . ' — ' . t('brand.name');
require_once __DIR__ . '/_layout.php';

if ($action === 'list'):
    $courses = $pdo->query(
        'SELECT c.*, (SELECT COUNT(*) FROM lessons WHERE course_id=c.id) AS lc FROM courses c ORDER BY c.created_at DESC'
    )->fetchAll();
?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1"><?= e(t('admin.courses')) ?></h2>
            <p class="text-muted mb-0"><?= count($courses) ?> <?= e(t('admin.total')) ?></p>
        </div>
        <a href="?action=new" class="btn btn-primary btn-pill">
            <i class="bi bi-plus-lg me-1"></i><?= e(t('admin.add_course')) ?>
        </a>
    </div>

    <div class="card border" style="border-radius: var(--radius);">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr>
                        <th><?= e(t('admin.col_title')) ?></th>
                        <th><?= e(t('admin.col_category')) ?></th>
                        <th><?= e(t('admin.col_instructor')) ?></th>
                        <th><?= e(t('admin.col_lessons')) ?></th>
                        <th><?= e(t('admin.col_rating')) ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$courses): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5"><?= e(t('admin.no_courses')) ?></td></tr>
                <?php else: foreach ($courses as $c): ?>
                    <tr>
                        <td>
                            <div class="d-flex gap-2 align-items-center">
                                <?php if ($c['thumbnail']): ?>
                                    <img src="<?= e($c['thumbnail']) ?>" style="width:48px;height:34px;object-fit:cover;border-radius:6px;" alt="">
                                <?php else: ?>
                                    <div style="width:48px;height:34px;border-radius:6px;background:var(--ink-100);display:flex;align-items:center;justify-content:center;">
                                        <i class="bi bi-image text-muted" style="font-size:.8rem;"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="min-width-0">
                                    <div class="fw-semibold text-truncate" style="max-width:240px;"><?= e($c['title']) ?></div>
                                    <small class="text-muted text-truncate d-block" style="max-width:240px;"><?= e($c['description']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge text-bg-light"><?= e($c['category']) ?></span></td>
                        <td class="small"><?= e($c['instructor']) ?></td>
                        <td><?= (int)$c['lc'] ?></td>
                        <td><?= number_format((float)$c['rating'], 1) ?> ★</td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-ghost" href="<?= url('admin/lessons.php?course=' . (int)$c['id']) ?>" title="<?= e(t('admin.lessons')) ?>">
                                <i class="bi bi-list-ol"></i>
                            </a>
                            <a class="btn btn-sm btn-ghost" href="?action=edit&id=<?= (int)$c['id'] ?>">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="csrf"   value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id"     value="<?= (int)$c['id'] ?>">
                                <button class="btn btn-sm btn-ghost text-danger"
                                        data-confirm="<?= e(t('admin.confirm_delete_course')) ?>">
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

<?php else:
    $isEdit = ($action === 'edit' && $course['id'] > 0);
?>
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= url('admin/courses.php') ?>" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left"></i></a>
        <h2 class="mb-0"><?= e(t($isEdit ? 'admin.edit_course' : 'admin.new_course')) ?></h2>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger small">
            <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="card border p-4" style="border-radius: var(--radius);">
        <input type="hidden" name="csrf"   value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
        <input type="hidden" name="id"     value="<?= (int)$course['id'] ?>">

        <div class="mb-3">
            <label class="form-label fw-semibold"><?= e(t('admin.course_title')) ?></label>
            <input type="text" class="form-control form-control-lg" name="title"
                   value="<?= e($course['title']) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold"><?= e(t('admin.description')) ?></label>
            <textarea class="form-control" name="description" rows="4" required><?= e($course['description']) ?></textarea>
        </div>

        <!-- Thumbnail section -->
        <div class="mb-3">
            <label class="form-label fw-semibold"><?= e(t('admin.thumbnail_url')) ?></label>
            <input type="url" class="form-control" name="thumbnail"
                   value="<?= e($course['thumbnail']) ?>"
                   placeholder="https://...">
            <?php if ($isEdit && $course['thumbnail']): ?>
                <div class="mt-2 d-flex align-items-center gap-2">
                    <img src="<?= e($course['thumbnail']) ?>" style="height:48px;border-radius:6px;object-fit:cover;" alt="">
                    <small class="text-muted"><?= e(t('admin.thumbnail_keep')) ?></small>
                </div>
            <?php endif; ?>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold text-muted"><?= e(t('admin.thumbnail_or')) ?></label>
            <input type="file" class="form-control" name="thumbnail_file"
                   accept="image/jpeg,image/png,image/webp,image/gif">
            <div class="form-text">JPG, PNG, WebP — replaces the URL above if chosen.</div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold"><?= e(t('admin.category')) ?></label>
                <input type="text" class="form-control" name="category"
                       value="<?= e($course['category']) ?>"
                       placeholder="e.g. Web Development">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold"><?= e(t('admin.instructor')) ?></label>
                <input type="text" class="form-control" name="instructor"
                       value="<?= e($course['instructor']) ?>"
                       placeholder="Jane Smith">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold"><?= e(t('admin.rating_range')) ?></label>
                <input type="number" step="0.1" min="0" max="5" class="form-control"
                       name="rating" value="<?= e((string)$course['rating']) ?>">
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary btn-pill px-4">
                <i class="bi bi-check2 me-1"></i>
                <?= e(t($isEdit ? 'admin.save_changes' : 'admin.create_course')) ?>
            </button>
            <a href="<?= url('admin/courses.php') ?>" class="btn btn-ghost">
                <?= e(t('admin.cancel')) ?>
            </a>
        </div>
    </form>

<?php endif; ?>

<?php require_once __DIR__ . '/_layout_end.php'; ?>
