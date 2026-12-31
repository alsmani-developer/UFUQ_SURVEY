<?php

require dirname(__DIR__, 2) . '/src/bootstrap.php';
Auth::requireLogin();

$filters = [
    'id' => $_GET['id'] ?? '',
    'brand_id' => $_GET['brand_id'] ?? '',
    'region_id' => $_GET['region_id'] ?? '',
    'branch_id' => $_GET['branch_id'] ?? '',
    'from' => $_GET['from'] ?? '',
    'to' => $_GET['to'] ?? '',
    'has_photos' => $_GET['has_photos'] ?? '',
];
$page = (int) ($_GET['page'] ?? 1);
[$flash, $error] = admin_flash_take();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_verify()) {
        $_SESSION['admin_error'] = t('csrf_error');
    } else {
        try {
            $deleted = SurveyService::deleteResponse((int) ($_POST['id'] ?? 0));
            $_SESSION[$deleted ? 'admin_flash' : 'admin_error'] = $deleted ? t('response_deleted') : t('response_not_found');
        } catch (Throwable $e) {
            $_SESSION['admin_error'] = t('response_delete_error');
        }
    }
    $query = http_build_query(array_filter(array_merge($filters, ['page' => $page > 1 ? $page : '']), static fn ($v) => $v !== '' && $v !== null));
    redirect('admin/index.php' . ($query !== '' ? '?' . $query : ''));
}

try {
    $brands = SurveyService::brands(false);
    $regions = SurveyService::regions(false);
    $branches = SurveyService::branches(false);
    $stats = SurveyService::stats($filters);
    $list = SurveyService::list($filters, $page, 10);
} catch (Throwable $e) {
    render_layout_start(t('dashboard'), true);
    echo '<div class="wrap"><p class="flash-error banner">' . e(t('db_error')) . '</p></div>';
    render_layout_end();
    exit;
}

$qs = static function (array $extra = []) use ($filters): string {
    return http_build_query(array_filter(array_merge($filters, $extra), static fn ($v) => $v !== '' && $v !== null));
};

render_layout_start(t('dashboard'), true);
?>
<div class="wrap">
    <?php if ($flash): ?><p class="flash-ok"><?= e($flash) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="flash-error banner"><?= e($error) ?></p><?php endif; ?>
    <div class="stats">
        <div class="stat"><span><?= e(t('total_responses')) ?></span><b><?= (int) $stats['total'] ?></b></div>
        <div class="stat"><span><?= e(t('this_month')) ?></span><b><?= (int) ($stats['this_month'] ?? 0) ?></b></div>
        <div class="stat"><span><?= e(t('with_photos')) ?></span><b><?= (int) $stats['with_photos'] ?></b></div>
    </div>

    <section class="card settings-strip">
        <div>
            <span class="label"><?= e(t('contact_email')) ?></span>
            <b><?= e(Settings::contactEmail() !== '' ? Settings::contactEmail() : t('footer_email_empty')) ?></b>
        </div>
        <a class="btn btn-dark" href="<?= e(url('admin/settings.php')) ?>"><?= e(t('edit')) ?></a>
    </section>

    <form class="filter-bar" method="get">
        <label><?= e(t('survey_number')) ?>
            <input type="text" name="id" inputmode="numeric" value="<?= e((string) $filters['id']) ?>">
        </label>
        <label><?= e(t('brand')) ?>
            <select name="brand_id">
                <option value=""><?= e(t('all')) ?></option>
                <?php foreach ($brands as $b): ?>
                    <option value="<?= (int) $b['id'] ?>"<?= (string) $filters['brand_id'] === (string) $b['id'] ? ' selected' : '' ?>><?= e(SurveyService::localizedName($b)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= e(t('region')) ?>
            <select name="region_id">
                <option value=""><?= e(t('all')) ?></option>
                <?php foreach ($regions as $r): ?>
                    <option value="<?= (int) $r['id'] ?>"<?= (string) $filters['region_id'] === (string) $r['id'] ? ' selected' : '' ?>><?= e(SurveyService::localizedName($r)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= e(t('branch')) ?>
            <select name="branch_id">
                <option value=""><?= e(t('all')) ?></option>
                <?php foreach ($branches as $br): ?>
                    <option value="<?= (int) $br['id'] ?>"<?= (string) $filters['branch_id'] === (string) $br['id'] ? ' selected' : '' ?>><?= e(SurveyService::localizedName($br) . ' · ' . place_name($br, 'brand_ar', 'brand_en')) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= e(t('from')) ?>
            <input type="date" name="from" value="<?= e((string) $filters['from']) ?>">
        </label>
        <label><?= e(t('to')) ?>
            <input type="date" name="to" value="<?= e((string) $filters['to']) ?>">
        </label>
        <label><?= e(t('photos')) ?>
            <select name="has_photos">
                <option value=""><?= e(t('all')) ?></option>
                <option value="1"<?= $filters['has_photos'] === '1' ? ' selected' : '' ?>><?= e(t('has_photos')) ?></option>
            </select>
        </label>
        <div class="filter-actions">
            <button class="btn btn-dark" type="submit"><?= e(t('apply')) ?></button>
            <a class="btn" href="<?= e(url('admin/index.php')) ?>"><?= e(t('reset')) ?></a>
            <a class="btn" href="<?= e(url('admin/export.php?' . $qs())) ?>"><?= e(t('export_csv')) ?></a>
        </div>
    </form>

    <div class="table-wrap">
        <?php if (!$list['rows']): ?>
            <p class="empty"><?= e(t('no_responses')) ?></p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= e(t('name')) ?></th>
                        <th><?= e(t('brand')) ?></th>
                        <th><?= e(t('region')) ?></th>
                        <th><?= e(t('branch')) ?></th>
                        <th><?= e(t('photos')) ?></th>
                        <th><?= e(t('submitted_at')) ?></th>
                        <th><?= e(t('actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($list['rows'] as $row): ?>
                    <?php $thumbs = SurveyService::thumbnails((int) $row['id']); ?>
                    <tr>
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= e($row['name']) ?><br><small><?= e($row['phone']) ?></small></td>
                        <td class="brand-cell">
                            <?php render_brand_logo($row['brand_logo'] ?? null, place_name($row, 'brand_ar', 'brand_en'), 'brand-logo-sm', $row); ?>
                            <span><?= e(place_name($row, 'brand_ar', 'brand_en')) ?></span>
                        </td>
                        <td><?= e(place_name($row, 'region_ar', 'region_en')) ?></td>
                        <td><?= e($row['branch_ar'] ? place_name($row, 'branch_ar', 'branch_en') : '—') ?></td>
                        <td>
                            <div class="thumbs">
                                <?php foreach ($thumbs as $img): ?>
                                    <img src="<?= e(UploadService::url($img['filename'])) ?>" alt="">
                                <?php endforeach; ?>
                                <?php if ((int) $row['photo_count'] === 0): ?>—<?php endif; ?>
                            </div>
                        </td>
                        <td><?= e($row['created_at']) ?></td>
                        <td>
                            <div class="row-actions">
                                <a class="btn" href="<?= e(url('admin/response.php?id=' . (int) $row['id'])) ?>"><?= e(t('view')) ?></a>
                                <button class="btn" type="button" data-pdf-export data-id="<?= (int) $row['id'] ?>"><?= e(t('export_pdf')) ?></button>
                                <button
                                    class="btn btn-danger-outline"
                                    type="button"
                                    data-delete-response
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-name="<?= e($row['name']) ?>"
                                    data-phone="<?= e($row['phone']) ?>"
                                ><?= e(t('delete')) ?></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php if ($list['pages'] > 1): ?>
        <nav class="pager" aria-label="<?= e(t('pagination')) ?>">
            <?php for ($p = 1; $p <= $list['pages']; $p++): ?>
                <a class="btn<?= $p === $list['page'] ? ' is-active' : '' ?>" href="<?= e(url('admin/index.php?' . $qs(['page' => $p]))) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</div>
<?php
$modalQuery = http_build_query(array_filter(array_merge($filters, ['page' => $page > 1 ? $page : '']), static fn ($v) => $v !== '' && $v !== null));
render_pdf_client_modal();
render_delete_response_modal(url('admin/index.php' . ($modalQuery !== '' ? '?' . $modalQuery : '')));
render_layout_end();
