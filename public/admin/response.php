<?php

require dirname(__DIR__, 2) . '/src/bootstrap.php';
Auth::requireLogin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_verify()) {
        $_SESSION['admin_error'] = t('csrf_error');
        redirect('admin/response.php?id=' . $id);
    }
    try {
        $deleted = SurveyService::deleteResponse($id);
        $_SESSION[$deleted ? 'admin_flash' : 'admin_error'] = $deleted ? t('response_deleted') : t('response_not_found');
    } catch (Throwable $e) {
        $_SESSION['admin_error'] = t('response_delete_error');
        redirect('admin/response.php?id=' . $id);
    }
    redirect('admin/index.php');
}

$row = $id ? SurveyService::find($id) : null;
if (!$row) {
    redirect('admin/index.php');
}

[$flash, $error] = admin_flash_take();

$invoiceImages = $row['invoice_images'] ?? [];
$noteImages = $row['note_images'] ?? ($row['images'] ?? []);

$renderGallery = static function (array $images, string $extraClass = ''): void {
    ?>
    <div class="gallery<?= $extraClass !== '' ? ' ' . e($extraClass) : '' ?>">
        <?php foreach ($images as $img): ?>
            <a href="<?= e(UploadService::url($img['filename'])) ?>" data-full="<?= e(UploadService::url($img['filename'])) ?>">
                <img src="<?= e(UploadService::url($img['filename'])) ?>" alt="<?= e($img['original_name']) ?>">
            </a>
        <?php endforeach; ?>
    </div>
    <?php
};

render_layout_start(t('response_detail'), true);
?>
<div class="wrap">
    <?php if ($flash): ?><p class="flash-ok"><?= e($flash) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="flash-error banner"><?= e($error) ?></p><?php endif; ?>
    <p class="detail-actions">
        <a class="btn" href="<?= e(url('admin/index.php')) ?>"><?= e(t('back')) ?></a>
        <button class="btn btn-dark" type="button" data-pdf-export data-id="<?= (int) $row['id'] ?>"><?= e(t('export_pdf')) ?></button>
        <button
            class="btn btn-danger-outline"
            type="button"
            data-delete-response
            data-id="<?= (int) $row['id'] ?>"
            data-name="<?= e($row['name']) ?>"
            data-phone="<?= e($row['phone']) ?>"
        ><?= e(t('delete_response')) ?></button>
    </p>
    <section class="card">
        <h2><?= e(t('response_detail')) ?> · <?= (int) $row['id'] ?></h2>
        <div class="detail-grid">
            <div>
                <div class="kv"><span><?= e(t('name')) ?></span><b><?= e($row['name']) ?></b></div>
                <div class="kv"><span><?= e(t('phone')) ?></span><b><?= e($row['phone']) ?></b></div>
                <div class="kv"><span><?= e(t('brand')) ?></span><b class="brand-cell">
                    <?php render_brand_logo($row['brand_logo'] ?? null, place_name($row, 'brand_ar', 'brand_en'), 'brand-logo-sm', $row); ?>
                    <?= e(place_name($row, 'brand_ar', 'brand_en')) ?>
                </b></div>
                <div class="kv"><span><?= e(t('region')) ?></span><b><?= e(place_name($row, 'region_ar', 'region_en')) ?></b></div>
            </div>
            <div>
                <div class="kv"><span><?= e(t('branch')) ?></span><b><?= e(!empty($row['branch_ar']) ? place_name($row, 'branch_ar', 'branch_en') : '—') ?></b></div>
                <div class="kv"><span><?= e(t('visit_date')) ?></span><b><?= e($row['visit_date']) ?></b></div>
                <div class="kv"><span><?= e(t('visit_time')) ?></span><b><?= e(substr((string) $row['visit_time'], 0, 5)) ?></b></div>
                <div class="kv"><span><?= e(t('submitted_at')) ?></span><b><?= e($row['created_at']) ?></b></div>
            </div>
        </div>
    </section>

    <section class="card">
        <h2><?= e(t('ratings_title')) ?></h2>
        <?php if (empty($row['answers'])): ?>
            <p class="empty">—</p>
        <?php else: ?>
            <?php foreach ($row['answers'] as $answer): ?>
                <div class="answer-block">
                    <span class="label"><?= e(SurveyService::localizedQuestion($answer)) ?></span>
                    <p><?= nl2br(e($answer['answer_text'])) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="response-media">
            <div class="response-notes">
                <h2><?= e(t('notes_photos_title')) ?></h2>
                <?php if (empty($noteImages)): ?>
                    <p class="empty">—</p>
                <?php else: ?>
                    <?php $renderGallery($noteImages); ?>
                <?php endif; ?>
            </div>
            <div class="response-invoice">
                <h2><?= e(t('invoice_hint')) ?></h2>
                <?php if (empty($invoiceImages)): ?>
                    <p class="empty">—</p>
                <?php else: ?>
                    <?php $renderGallery($invoiceImages, 'invoice-gallery'); ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<div class="lightbox" id="lightbox" role="dialog" aria-modal="true">
    <button type="button" class="btn"><?= e(t('lightbox_close')) ?></button>
    <img id="lightbox-img" alt="">
</div>
<?php
render_pdf_client_modal();
render_delete_response_modal(url('admin/response.php?id=' . (int) $row['id']));
render_layout_end();
