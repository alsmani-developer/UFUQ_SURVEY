<?php

require dirname(__DIR__) . '/src/bootstrap.php';

if (empty($_SESSION['survey_thanks'])) {
    redirect('index.php');
}
unset($_SESSION['survey_thanks']);

render_layout_start(t('thanks_title'));
?>
<div class="wrap">
    <div class="thanks">
        <span class="thanks-logo">
            <img src="<?= e(url('assets/img/logo.jpg')) ?>" alt="<?= e(t('app_name')) ?>">
        </span>
        <h1><?= e(t('thanks_title')) ?></h1>
        <p><?= e(t('thanks_body')) ?></p>
        <p><a class="btn btn-dark" href="<?= e(url('index.php')) ?>"><?= e(t('back_home')) ?></a></p>
    </div>
</div>
<?php
render_layout_end();
