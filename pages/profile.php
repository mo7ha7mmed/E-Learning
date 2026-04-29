<?php
require_once __DIR__ . '/../includes/config.php';
require_login();

$user = current_user();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = t('auth.errors.security');
    } elseif ($action === 'update_profile') {
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($name === '' || $email === '')              $errors[] = t('profile.err.required');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = t('profile.err.invalid_email');

        if (!$errors) {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = :e AND id != :id');
            $check->execute([':e' => $email, ':id' => $user['id']]);
            if ($check->fetch()) {
                $errors[] = t('profile.err.email_taken');
            } else {
                $stmt = $pdo->prepare('UPDATE users SET name = :n, email = :e WHERE id = :id');
                $stmt->execute([':n' => $name, ':e' => $email, ':id' => $user['id']]);
                $_SESSION['user']['name']  = $name;
                $_SESSION['user']['email'] = $email;
                set_flash('success', t('profile.updated'));
                redirect('pages/profile.php');
            }
        }
    } elseif ($action === 'update_password') {
        $current = $_POST['current'] ?? '';
        $new     = $_POST['new']     ?? '';
        $confirm = $_POST['confirm'] ?? '';

        $row = $pdo->prepare('SELECT password FROM users WHERE id = :id');
        $row->execute([':id' => $user['id']]);
        $hash = $row->fetchColumn();

        if (!password_verify($current, $hash)) $errors[] = t('profile.err.wrong_current');
        if (strlen($new) < 6)                  $errors[] = t('profile.err.short_new');
        if ($new !== $confirm)                 $errors[] = t('profile.err.no_match');

        if (!$errors) {
            $stmt = $pdo->prepare('UPDATE users SET password = :p WHERE id = :id');
            $stmt->execute([':p' => password_hash($new, PASSWORD_DEFAULT), ':id' => $user['id']]);
            set_flash('success', t('profile.password_changed'));
            redirect('pages/profile.php');
        }
    }
}

$page_title = t('profile.title') . ' — ' . t('brand.name');
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="dash-shell">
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
            <a href="<?= url('pages/dashboard.php') ?>"><i class="bi bi-collection-play"></i> <?= e(t('dash.my_courses_short')) ?></a>
            <a href="<?= url('pages/dashboard.php?tab=bookmarks') ?>"><i class="bi bi-bookmark"></i> <?= e(t('dash.section_bookmarks')) ?></a>
            <a href="<?= url('pages/dashboard.php?tab=stats') ?>"><i class="bi bi-bar-chart"></i> <?= e(t('dash.section_stats')) ?></a>
            <div class="group-label"><?= e(t('dash.group_account')) ?></div>
            <a class="active" href="<?= url('pages/profile.php') ?>"><i class="bi bi-person"></i> <?= e(t('nav.profile')) ?></a>
            <hr class="my-2">
            <a class="text-danger" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right"></i> <?= e(t('nav.signout')) ?></a>
        </aside>

        <main class="dash-main">
            <h2 class="mb-1"><?= e(t('profile.title')) ?></h2>
            <p class="text-muted"><?= e(t('profile.subtitle')) ?></p>

            <?php if ($errors): ?>
                <div class="alert alert-danger small">
                    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card border p-4" style="border-radius: var(--radius);">
                        <h5 class="mb-3"><?= e(t('profile.basic_info')) ?></h5>
                        <form method="post">
                            <input type="hidden" name="csrf"   value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="mb-3">
                                <label class="form-label small fw-semibold"><?= e(t('auth.full_name')) ?></label>
                                <input type="text" class="form-control form-control-lg" name="name"
                                       value="<?= e($user['name']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold"><?= e(t('auth.email')) ?></label>
                                <input type="email" class="form-control form-control-lg" name="email"
                                       value="<?= e($user['email']) ?>" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-pill px-4">
                                <i class="bi bi-check2 me-1"></i><?= e(t('profile.save_changes')) ?>
                            </button>
                        </form>
                    </div>

                    <div class="card border p-4 mt-4" style="border-radius: var(--radius);">
                        <h5 class="mb-1"><?= e(t('profile.change_password')) ?></h5>
                        <p class="text-muted small mb-3"><?= e(t('profile.password_strong')) ?></p>
                        <form method="post">
                            <input type="hidden" name="csrf"   value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update_password">

                            <div class="mb-3">
                                <label class="form-label small fw-semibold"><?= e(t('profile.current_password')) ?></label>
                                <input type="password" class="form-control" name="current" required>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold"><?= e(t('profile.new_password')) ?></label>
                                    <input type="password" class="form-control" name="new" required minlength="6">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold"><?= e(t('auth.confirm')) ?></label>
                                    <input type="password" class="form-control" name="confirm" required minlength="6">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-pill px-4 mt-3">
                                <i class="bi bi-shield-lock me-1"></i><?= e(t('profile.update_password')) ?>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card border p-4 text-center" style="border-radius: var(--radius);">
                        <span class="avatar mx-auto" style="width:84px;height:84px;font-size:2rem;">
                            <?= strtoupper(mb_substr($user['name'], 0, 1)) ?>
                        </span>
                        <h5 class="mt-3 mb-1"><?= e($user['name']) ?></h5>
                        <p class="text-muted small mb-2"><?= e($user['email']) ?></p>
                        <span class="badge text-bg-light mx-auto"><?= e(ucfirst($user['role'])) ?></span>
                        <hr class="my-3">
                        <ul class="list-unstyled small text-muted mb-0 text-start">
                            <li class="mb-1"><i class="bi bi-shield-check text-success me-2"></i><?= e(t('profile.coming_2fa')) ?></li>
                            <li class="mb-1"><i class="bi bi-bell text-success me-2"></i><?= e(t('profile.coming_notif')) ?></li>
                            <li><i class="bi bi-cloud-arrow-up text-success me-2"></i><?= e(t('profile.coming_avatar')) ?></li>
                        </ul>
                    </div>

                    <div class="card border p-4 mt-4" style="border-radius: var(--radius); border-color: var(--danger) !important;">
                        <h6 class="text-danger mb-1"><?= e(t('profile.danger_zone')) ?></h6>
                        <p class="text-muted small mb-3"><?= e(t('profile.danger_sub')) ?></p>
                        <button class="btn btn-outline-danger btn-pill" disabled>
                            <i class="bi bi-trash me-1"></i><?= e(t('profile.delete_disabled')) ?>
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
