<footer class="app-footer mt-5">
    <div class="container py-5">
        <div class="row gy-4">
            <div class="col-lg-4">
                <a class="navbar-brand d-flex align-items-center gap-2 mb-3" href="<?= url('index.php') ?>">
                    <span class="brand-mark"><?= current_lang() === 'ar' ? 'ن' : 'N' ?></span>
                    <span class="brand-text"><?= e(t('brand.name')) ?></span>
                </a>
                <p class="text-muted mb-3"><?= e(t('footer.tagline')) ?></p>
                <div class="d-flex gap-2">
                    <a class="social-btn" href="#" aria-label="X"><i class="bi bi-twitter-x"></i></a>
                    <a class="social-btn" href="#" aria-label="GitHub"><i class="bi bi-github"></i></a>
                    <a class="social-btn" href="#" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
                    <a class="social-btn" href="#" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="footer-heading"><?= e(t('footer.learn')) ?></h6>
                <ul class="list-unstyled small">
                    <li><a href="<?= url('pages/courses.php') ?>"><?= e(t('footer.all_courses')) ?></a></li>
                    <li><a href="<?= url('pages/courses.php?cat=Web+Development') ?>"><?= e(t('footer.web_dev')) ?></a></li>
                    <li><a href="<?= url('pages/courses.php?cat=Design') ?>"><?= e(t('footer.design')) ?></a></li>
                    <li><a href="<?= url('pages/courses.php?cat=Data+Science') ?>"><?= e(t('footer.data_science')) ?></a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="footer-heading"><?= e(t('footer.company')) ?></h6>
                <ul class="list-unstyled small">
                    <li><a href="#"><?= e(t('footer.about')) ?></a></li>
                    <li><a href="#"><?= e(t('footer.careers')) ?></a></li>
                    <li><a href="#"><?= e(t('footer.press')) ?></a></li>
                    <li><a href="#"><?= e(t('footer.blog')) ?></a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h6 class="footer-heading"><?= e(t('footer.newsletter_title')) ?></h6>
                <p class="text-muted small mb-2"><?= e(t('footer.newsletter_sub')) ?></p>
                <form class="d-flex gap-2" onsubmit="event.preventDefault(); showToast('success', window.LS.t.footer_subscribed);">
                    <input type="email" class="form-control" placeholder="<?= e(t('footer.newsletter_email')) ?>" required>
                    <button class="btn btn-primary btn-pill px-3" type="submit"><?= e(t('footer.subscribe')) ?></button>
                </form>
            </div>
        </div>
        <hr class="my-4">
        <div class="d-flex flex-wrap justify-content-between gap-2 small text-muted">
            <span><?= e(t('footer.copyright', ['year' => date('Y')])) ?></span>
            <span><?= e(t('footer.built_with')) ?></span>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- App JS -->
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
