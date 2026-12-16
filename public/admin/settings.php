<?php

require dirname(__DIR__, 2) . '/src/bootstrap.php';
Auth::requireLogin();

$flash = '';
$error = '';
$email = Settings::contactEmail();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = t('csrf_error');
    } else {
        $email = trim((string) ($_POST['contact_email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = t('invalid_email');
        } else {
            Settings::set('contact_email', $email);
            $flash = t('saved');
        }
    }
}

render_layout_start(t('settings'), true);
?>
<div class="wrap">
    <?php if ($flash): ?><p class="flash-ok"><?= e($flash) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="flash-error banner"><?= e($error) ?></p><?php endif; ?>
    <form class="login-card" method="post">
        <?= csrf_field() ?>
        <h1><?= e(t('settings')) ?></h1>
        <label class="field">
            <span class="label"><?= e(t('contact_email')) ?></span>
            <input type="email" name="contact_email" autocomplete="email" value="<?= e($email) ?>" placeholder="info@example.com">
        </label>
        <p class="hint"><?= e(t('contact_email_hint')) ?></p>
        <button class="btn-primary" type="submit"><?= e(t('save')) ?></button>
    </form>
</div>
<?php
render_layout_end();
