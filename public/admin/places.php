<?php

require dirname(__DIR__, 2) . '/src/bootstrap.php';
Auth::requireLogin();

$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = t('csrf_error');
    } else {
        $table = (string) ($_POST['table'] ?? 'brands');
        if (!in_array($table, ['brands', 'regions', 'branches'], true)) {
            $table = 'brands';
        }
        $action = $_POST['action'] ?? 'save';
        $id = (int) ($_POST['id'] ?? 0);
        if ($action === 'delete') {
            $ok = $table === 'branches'
                ? SurveyService::deleteBranch($id)
                : SurveyService::deletePlace($table, $id);
            if (!$ok) {
                $error = $table === 'branches' ? t('cannot_delete') : t('cannot_delete_linked');
            } else {
                $flash = t('deleted');
            }
        } else {
            $nameAr = trim((string) ($_POST['name_ar'] ?? ''));
            $nameEn = trim((string) ($_POST['name_en'] ?? ''));
            if ($nameAr === '' || $nameEn === '') {
                $error = t('required');
            } elseif ($table === 'branches') {
                $brandId = (int) ($_POST['brand_id'] ?? 0);
                $regionId = (int) ($_POST['region_id'] ?? 0);
                if ($brandId < 1 || $regionId < 1) {
                    $error = t('required');
                } else {
                    SurveyService::saveBranch([
                        'brand_id' => $brandId,
                        'region_id' => $regionId,
                        'name_ar' => $nameAr,
                        'name_en' => $nameEn,
                        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
                        'is_active' => isset($_POST['is_active']) ? 1 : 0,
                    ], $id ?: null);
                    $flash = t('saved');
                }
            } else {
                $savedId = SurveyService::savePlace($table, [
                    'name_ar' => $nameAr,
                    'name_en' => $nameEn,
                    'sort_order' => (int) ($_POST['sort_order'] ?? 0),
                    'is_active' => isset($_POST['is_active']) ? 1 : 0,
                ], $id ?: null);

                if ($table === 'brands') {
                    try {
                        if (!empty($_POST['remove_logo'])) {
                            SurveyService::setBrandLogo($savedId, '');
                        }
                        if (!empty($_FILES['logo']['tmp_name']) && is_uploaded_file($_FILES['logo']['tmp_name'])) {
                            $filename = UploadService::storeBrandLogo(
                                $_FILES['logo'],
                                (int) $GLOBALS['config']['upload_max_bytes']
                            );
                            if ($filename) {
                                SurveyService::setBrandLogo($savedId, $filename);
                            }
                        }
                    } catch (Throwable $e) {
                        $error = $e->getMessage();
                    }
                }

                if ($error === '') {
                    $flash = t('saved');
                }
            }
        }
    }
}

$brands = SurveyService::brands(false);
$regions = SurveyService::regions(false);
$branchPage = (int) ($_GET['branch_page'] ?? 1);
$branchList = SurveyService::paginateBranches(false, $branchPage, 15);
$branches = $branchList['rows'];
$editTable = $_GET['edit_table'] ?? '';
$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId && in_array($editTable, ['brands', 'regions', 'branches'], true)) {
    if ($editTable === 'branches') {
        $editing = SurveyService::findBranch($editId);
        if ($editing) {
            $editing['_table'] = 'branches';
        }
    } else {
        $pool = $editTable === 'brands' ? $brands : $regions;
        foreach ($pool as $item) {
            if ((int) $item['id'] === $editId) {
                $editing = $item;
                $editing['_table'] = $editTable;
                break;
            }
        }
    }
}

function place_form(string $table, ?array $item, array $brands = [], array $regions = []): void
{
    ?>
    <form class="place-form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="table" value="<?= e($table) ?>">
        <input type="hidden" name="action" value="save">
        <?php if ($item): ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
        <?php endif; ?>
        <?php if ($table === 'branches'): ?>
            <select name="brand_id" required>
                <option value=""><?= e(t('brand')) ?></option>
                <?php foreach ($brands as $b): ?>
                    <option value="<?= (int) $b['id'] ?>"<?= (string) ($item['brand_id'] ?? '') === (string) $b['id'] ? ' selected' : '' ?>><?= e(SurveyService::localizedName($b)) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="region_id" required>
                <option value=""><?= e(t('region')) ?></option>
                <?php foreach ($regions as $r): ?>
                    <option value="<?= (int) $r['id'] ?>"<?= (string) ($item['region_id'] ?? '') === (string) $r['id'] ? ' selected' : '' ?>><?= e(SurveyService::localizedName($r)) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <input name="name_ar" required placeholder="<?= e(t('name_ar')) ?>" value="<?= e($item['name_ar'] ?? '') ?>">
        <input name="name_en" required placeholder="<?= e(t('name_en')) ?>" value="<?= e($item['name_en'] ?? '') ?>">
        <input name="sort_order" type="number" placeholder="<?= e(t('sort')) ?>" value="<?= e((string) ($item['sort_order'] ?? '0')) ?>">
        <?php if ($table === 'brands'): ?>
            <div class="logo-field">
                <span class="label"><?= e(t('brand_logo')) ?></span>
                <?php if (!empty($item['logo']) && brand_logo_src($item['logo'])): ?>
                    <div class="logo-current">
                        <?php render_brand_logo($item['logo'], $item['name_ar'] ?? t('current_logo'), 'brand-logo-admin', $item); ?>
                        <label class="logo-remove">
                            <input type="checkbox" name="remove_logo" value="1">
                            <?= e(t('remove_logo')) ?>
                        </label>
                    </div>
                <?php endif; ?>
                <input type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.jpg,.jpeg,.png,.webp">
            </div>
        <?php endif; ?>
        <label>
            <input type="checkbox" name="is_active" value="1"<?= empty($item) || !empty($item['is_active']) ? ' checked' : '' ?>>
            <?= e(t('active')) ?>
        </label>
        <button class="btn btn-dark" type="submit"><?= e($item ? t('save') : t('add')) ?></button>
    </form>
    <?php
}

function place_table(string $table, array $rows): void
{
    $isBrand = $table === 'brands';
    $isBranch = $table === 'branches';
    ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <?php if ($isBrand): ?><th><?= e(t('brand_logo')) ?></th><?php endif; ?>
                    <?php if ($isBranch): ?>
                        <th><?= e(t('brand')) ?></th>
                        <th><?= e(t('region')) ?></th>
                    <?php endif; ?>
                    <th><?= e(t('name_ar')) ?></th>
                    <th><?= e(t('name_en')) ?></th>
                    <th><?= e(t('sort')) ?></th>
                    <th><?= e(t('status')) ?></th>
                    <th><?= e(t('actions')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php if ($isBrand): ?>
                        <td>
                            <?php if (!empty($row['logo']) && brand_logo_src($row['logo'])): ?>
                                <?php render_brand_logo($row['logo'], $row['name_ar'], 'brand-logo-sm', $row); ?>
                            <?php else: ?>
                                <span class="muted"><?= e(t('no_logo')) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($isBranch): ?>
                        <td><?= e(place_name($row, 'brand_ar', 'brand_en')) ?></td>
                        <td><?= e(place_name($row, 'region_ar', 'region_en')) ?></td>
                    <?php endif; ?>
                    <td><?= e($row['name_ar']) ?></td>
                    <td><?= e($row['name_en']) ?></td>
                    <td><?= (int) $row['sort_order'] ?></td>
                    <td><?= !empty($row['is_active']) ? e(t('active')) : e(t('inactive')) ?></td>
                    <td>
                        <a class="btn" href="<?= e(url('admin/places.php?edit=' . (int) $row['id'] . '&edit_table=' . $table . ($table === 'branches' ? '&branch_page=' . (int) ($_GET['branch_page'] ?? 1) : ''))) ?>"><?= e(t('edit')) ?></a>
                        <form method="post" style="display:inline" onsubmit="return confirm('OK?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="table" value="<?= e($table) ?>">
                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button class="btn" type="submit"><?= e(t('delete')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

render_layout_start(t('places'), true);
?>
<div class="wrap">
    <?php if ($flash): ?><p class="flash-ok"><?= e($flash) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="flash-error banner"><?= e($error) ?></p><?php endif; ?>

    <?php if ($editing): ?>
        <section class="card">
            <h2><?= e(t('edit')) ?></h2>
            <?php place_form($editing['_table'], $editing, $brands, $regions); ?>
        </section>
    <?php endif; ?>

    <div class="two-col">
        <section class="card">
            <h2><?= e(t('brands')) ?></h2>
            <?php place_form('brands', null); ?>
            <?php place_table('brands', $brands); ?>
        </section>
        <section class="card">
            <h2><?= e(t('regions')) ?></h2>
            <?php place_form('regions', null); ?>
            <?php place_table('regions', $regions); ?>
        </section>
    </div>
    <section class="card">
        <h2><?= e(t('branches')) ?> <small class="muted">(<?= (int) $branchList['total'] ?>)</small></h2>
        <?php place_form('branches', null, $brands, $regions); ?>
        <?php place_table('branches', $branches); ?>
        <?php if ($branchList['pages'] > 1): ?>
            <nav class="pager" aria-label="<?= e(t('pagination')) ?>">
                <?php for ($p = 1; $p <= $branchList['pages']; $p++): ?>
                    <a class="btn<?= $p === $branchList['page'] ? ' is-active' : '' ?>" href="<?= e(url('admin/places.php?branch_page=' . $p)) ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</div>
<?php
render_layout_end();
