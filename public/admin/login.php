<?php

require dirname(__DIR__, 2) . '/src/bootstrap.php';

if (Auth::check()) {
    redirect('admin/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = t('csrf_error');
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if (Auth::attempt($email, $password)) {
            redirect('admin/index.php');
        }
        $error = t('login_error');
    }
}

render_layout_start(t('admin_login'), true);
?>
<div class="wrap">
    <form class="login-card" method="post">
        <?= csrf_field() ?>
        <h1><?= e(t('admin_login')) ?></h1>
        <?php if ($error): ?><p class="flash-error"><?= e($error) ?></p><?php endif; ?>
        <label class="field">
            <span class="label"><?= e(t('email')) ?></span>
            <input type="email" name="email" autocomplete="username" required value="<?= e((string) ($_POST['email'] ?? '')) ?>">
        </label>
        <label class="field">
            <span class="label"><?= e(t('password')) ?></span>
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="btn-primary" type="submit"><?= e(t('login')) ?></button>
        <p class="hint"><?= e(t('login_hint')) ?></p>
    </form>
</div>
<?php
render_layout_end();
