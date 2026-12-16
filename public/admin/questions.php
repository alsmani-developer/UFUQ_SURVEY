<?php

require dirname(__DIR__, 2) . '/src/bootstrap.php';
Auth::requireLogin();

$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = t('csrf_error');
    } else {
        $action = $_POST['action'] ?? 'save';
        $id = (int) ($_POST['id'] ?? 0);
        if ($action === 'delete') {
            if (!SurveyService::deleteQuestion($id)) {
                $error = t('cannot_delete');
            } else {
                $flash = t('deleted');
            }
        } else {
            $titleAr = trim((string) ($_POST['title_ar'] ?? ''));
            $titleEn = trim((string) ($_POST['title_en'] ?? ''));
            if ($titleAr === '' || $titleEn === '') {
                $error = t('required');
            } else {
                SurveyService::saveQuestion([
                    'title_ar' => $titleAr,
                    'title_en' => $titleEn,
                    'sort_order' => (int) ($_POST['sort_order'] ?? 0),
                    'is_required' => isset($_POST['is_required']) ? 1 : 0,
                    'is_active' => isset($_POST['is_active']) ? 1 : 0,
                ], $id ?: null);
                $flash = t('saved');
            }
        }
    }
}

$questions = SurveyService::questions(false);
$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId) {
    foreach ($questions as $item) {
        if ((int) $item['id'] === $editId) {
            $editing = $item;
            break;
        }
    }
}

function question_form(?array $item): void
{
    ?>
    <form class="place-form" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <?php if ($item): ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
        <?php endif; ?>
        <input name="title_ar" required placeholder="<?= e(t('title_ar')) ?>" value="<?= e($item['title_ar'] ?? '') ?>">
        <input name="title_en" required placeholder="<?= e(t('title_en')) ?>" value="<?= e($item['title_en'] ?? '') ?>">
        <input name="sort_order" type="number" placeholder="<?= e(t('sort')) ?>" value="<?= e((string) ($item['sort_order'] ?? '0')) ?>">
        <label>
            <input type="checkbox" name="is_required" value="1"<?= empty($item) || !empty($item['is_required']) ? ' checked' : '' ?>>
            <?= e(t('is_required')) ?>
        </label>
        <label>
            <input type="checkbox" name="is_active" value="1"<?= empty($item) || !empty($item['is_active']) ? ' checked' : '' ?>>
            <?= e(t('active')) ?>
        </label>
        <button class="btn btn-dark" type="submit"><?= e($item ? t('save') : t('add')) ?></button>
    </form>
    <?php
}

render_layout_start(t('questions'), true);
?>
<div class="wrap">
    <?php if ($flash): ?><p class="flash-ok"><?= e($flash) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="flash-error banner"><?= e($error) ?></p><?php endif; ?>

    <?php if ($editing): ?>
        <section class="card">
            <h2><?= e(t('edit')) ?></h2>
            <?php question_form($editing); ?>
        </section>
    <?php endif; ?>

    <section class="card">
        <h2><?= e(t('questions')) ?></h2>
        <?php question_form(null); ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= e(t('title_ar')) ?></th>
                        <th><?= e(t('title_en')) ?></th>
                        <th><?= e(t('sort')) ?></th>
                        <th><?= e(t('is_required')) ?></th>
                        <th><?= e(t('status')) ?></th>
                        <th><?= e(t('actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($questions as $row): ?>
                    <tr>
                        <td><?= e($row['title_ar']) ?></td>
                        <td><?= e($row['title_en']) ?></td>
                        <td><?= (int) $row['sort_order'] ?></td>
                        <td><?= !empty($row['is_required']) ? e(t('yes')) : e(t('no')) ?></td>
                        <td><?= !empty($row['is_active']) ? e(t('active')) : e(t('inactive')) ?></td>
                        <td>
                            <a class="btn" href="<?= e(url('admin/questions.php?edit=' . (int) $row['id'])) ?>"><?= e(t('edit')) ?></a>
                            <form method="post" style="display:inline" onsubmit="return confirm('OK?');">
                                <?= csrf_field() ?>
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
    </section>
</div>
<?php
render_layout_end();
