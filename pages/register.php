<?php
require_once __DIR__ . '/../includes/config.php';

if (is_logged_in()) redirect('pages/dashboard.php');

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = t('auth.errors.security');
    } else {
        $name      = trim($_POST['name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';

        if ($name === '' || $email === '' || $password === '') $errors[] = t('auth.errors.all_required');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))         $errors[] = t('auth.errors.invalid_email');
        if (strlen($password) < 6)                              $errors[] = t('auth.errors.short_pass');
        if ($password !== $password2)                           $errors[] = t('auth.errors.no_match');

        if (!$errors) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :e');
            $stmt->execute([':e' => $email]);
            if ($stmt->fetch()) {
                $errors[] = t('auth.errors.email_exists');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:n, :e, :p, "student")');
                $stmt->execute([':n' => $name, ':e' => $email, ':p' => $hash]);
                $userId = (int)$pdo->lastInsertId();

                $_SESSION['user'] = [
                    'id'    => $userId,
                    'name'  => $name,
                    'email' => $email,
                    'role'  => 'student',
                ];
                set_flash('success', t('auth.welcome_aboard', ['name' => $name]));
                redirect('pages/dashboard.php');
            }
        }
    }
}

$page_title = t('auth.create_btn') . ' — ' . t('brand.name');
require_once __DIR__ . '/../includes/header.php';
?>
<section class="auth-shell">
    <aside class="auth-side">
        <div>
            <a class="navbar-brand d-flex align-items-center gap-2 text-white" href="<?= url('index.php') ?>">
                <span class="brand-mark" style="background: rgba(255,255,255,.15);"><?= current_lang() === 'ar' ? 'ن' : 'N' ?></span>
                <span class="brand-text text-white"><?= e(t('brand.name')) ?></span>
            </a>
        </div>
        <div class="my-auto">
            <h2 class="display-5 mb-3"><?= t('auth.aside_register_t') ?></h2>
            <p class="lead opacity-75 mb-4" style="max-width: 460px;">
                <?= e(t('auth.aside_register_s')) ?>
            </p>
            <ul class="list-unstyled small mt-4 d-grid gap-2">
                <li><i class="bi bi-check-circle me-2"></i><?= e(t('auth.bullet_1')) ?></li>
                <li><i class="bi bi-check-circle me-2"></i><?= e(t('auth.bullet_2')) ?></li>
                <li><i class="bi bi-check-circle me-2"></i><?= e(t('auth.bullet_3')) ?></li>
            </ul>
        </div>
        <div class="small opacity-75"><?= e(t('auth.no_credit_card')) ?></div>
    </aside>

    <div class="auth-form">
        <div class="auth-card">
            <h1 class="h3 mb-1"><?= e(t('auth.create_account')) ?></h1>
            <p class="text-muted mb-4"><?= e(t('auth.takes_minute')) ?></p>

            <?php if ($errors): ?>
                <div class="alert alert-danger small">
                    <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label small fw-semibold"><?= e(t('auth.full_name')) ?></label>
                    <input type="text" class="form-control form-control-lg" name="name"
                           value="<?= e($name) ?>" placeholder="<?= e(t('auth.full_name_ph')) ?>" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold"><?= e(t('auth.email')) ?></label>
                    <input type="email" class="form-control form-control-lg" name="email"
                           value="<?= e($email) ?>" placeholder="<?= e(t('auth.email_ph')) ?>" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold"><?= e(t('auth.password')) ?></label>
                        <input type="password" class="form-control form-control-lg" name="password"
                               placeholder="<?= e(t('auth.password_short')) ?>" required minlength="6">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold"><?= e(t('auth.confirm')) ?></label>
                        <input type="password" class="form-control form-control-lg" name="password2"
                               placeholder="<?= e(t('auth.confirm_ph')) ?>" required minlength="6">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 btn-pill mt-2"><?= e(t('auth.create_btn')) ?></button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                <?= e(t('auth.have_account')) ?>
                <a href="<?= url('pages/login.php') ?>" class="fw-semibold"><?= e(t('auth.signin_btn')) ?></a>
            </p>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
