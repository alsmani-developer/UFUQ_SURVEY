<?php

require dirname(__DIR__) . '/src/bootstrap.php';

$errors = $_SESSION['form_errors'] ?? [];
$old = $_SESSION['form_old'] ?? [];
$banner = $_SESSION['form_banner'] ?? '';
unset($_SESSION['form_errors'], $_SESSION['form_old'], $_SESSION['form_banner']);

try {
    $brands = SurveyService::brands();
    $regions = SurveyService::regions();
    $branches = SurveyService::branches();
    $questions = SurveyService::questions();
} catch (Throwable $e) {
    render_layout_start(t('survey_title'));
    echo '<div class="wrap"><p class="flash-error banner">' . e(t('db_error')) . '</p></div>';
    render_layout_end();
    exit;
}

$val = static function (string $key, string $default = '') use ($old): string {
    return (string) ($old[$key] ?? $default);
};
$checked = static function (string $key, $value) use ($old): string {
    $cur = $old[$key] ?? null;
    return (string) $cur === (string) $value ? ' checked' : '';
};
$answerVal = static function (int $id) use ($old): string {
    $answers = $old['answers'] ?? [];
    if (!is_array($answers)) {
        return '';
    }
    return (string) ($answers[$id] ?? $answers[(string) $id] ?? '');
};

$invoiceAfterId = null;
foreach ($questions as $q) {
    $titleAr = (string) ($q['title_ar'] ?? '');
    if (str_contains($titleAr, 'تجهيز طلبك')) {
        $invoiceAfterId = (int) $q['id'];
        break;
    }
}
if ($invoiceAfterId === null) {
    foreach ($questions as $q) {
        $titleAr = (string) ($q['title_ar'] ?? '');
        if (str_contains($titleAr, 'وقت تجهيز')) {
            $invoiceAfterId = (int) $q['id'];
            break;
        }
    }
}

$renderPhotoField = static function (
    string $id,
    string $inputName,
    string $label,
    int $maxFiles,
    bool $required = false
) use ($errors): void {
    ?>
    <div class="file-block">
        <span class="label"><?= e($label) ?><?php if ($required): ?> <small class="muted">*</small><?php endif; ?></span>
        <?php if ($id === 'invoice'): ?><p class="muted file-hint"><?= e(t('invoice_hint')) ?></p><?php endif; ?>
        <input
            type="file"
            id="<?= e($id) ?>"
            class="js-photos visually-hidden"
            name="<?= e($inputName) ?>"
            accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.jpg,.jpeg,.png,.webp,.heic,.heif"
            <?= $maxFiles > 1 ? 'multiple' : '' ?>
            data-grid="<?= e($id) ?>-grid"
            data-add="<?= e($id) ?>-add"
            data-error="<?= e($id) ?>-error"
            data-max-files="<?= (int) $maxFiles ?>"
            data-max-bytes="<?= (int) $GLOBALS['config']['upload_max_bytes'] ?>"
            data-msg-large="<?= e(t('file_too_large')) ?>"
            data-msg-type="<?= e(t('file_type_invalid')) ?>"
            data-msg-many="<?= e($id === 'invoice' ? t('too_many_invoice') : t('too_many_files')) ?>"
            data-msg-remove="<?= e(t('remove_file')) ?>"
        >
        <div id="<?= e($id) ?>-grid" class="file-grid" aria-live="polite"></div>
        <p id="<?= e($id) ?>-error" class="file-error" role="alert"></p>
        <?php if (!empty($errors[$id])): ?><p class="field-error"><?= e($errors[$id]) ?></p><?php endif; ?>
        <div class="file-actions">
            <button type="button" class="btn-add-file" id="<?= e($id) ?>-add">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M12 16V4M12 4l-4 4M12 4l4 4"/>
                    <path d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
                </svg>
                <?= e(t('add_file')) ?>
            </button>
        </div>
    </div>
    <?php
};

$branchPayload = array_map(static function (array $b): array {
    return [
        'id' => (int) $b['id'],
        'brand_id' => (int) $b['brand_id'],
        'region_id' => (int) $b['region_id'],
        'name' => SurveyService::localizedName($b),
    ];
}, $branches);

render_layout_start(t('survey_title'));
?>
<div class="wrap">
    <p class="intro"><?= e(t('survey_intro')) ?></p>
    <?php if ($banner): ?>
        <p class="flash-error banner"><?= e($banner) ?></p>
    <?php endif; ?>

    <form id="survey-form" class="survey-form" method="post" action="<?= e(url('submit.php')) ?>" enctype="multipart/form-data" novalidate data-required-msg="<?= e(t('required')) ?>" data-phone-msg="<?= e(t('invalid_phone')) ?>" data-submitting="<?= e(t('submitting')) ?>">
        <?= csrf_field() ?>

        <section class="card">
            <h2><?= e(t('visit_place')) ?></h2>
            <span class="label"><?= e(t('brand')) ?></span>
            <div class="choice-row brand-grid">
                <?php foreach ($brands as $brand): ?>
                    <?php $brandName = SurveyService::localizedName($brand); ?>
                    <label class="choice brand-choice">
                        <input type="radio" name="brand_id" value="<?= (int) $brand['id'] ?>"<?= $checked('brand_id', $brand['id']) ?>>
                        <span>
                            <?php render_brand_logo($brand['logo'] ?? null, $brandName, 'brand-logo', $brand); ?>
                            <em><?= e($brandName) ?></em>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($errors['brand_id'])): ?><p class="field-error"><?= e($errors['brand_id']) ?></p><?php endif; ?>

            <span class="label"><?= e(t('region')) ?></span>
            <div class="choice-row">
                <?php foreach ($regions as $region): ?>
                    <label class="choice">
                        <input type="radio" name="region_id" value="<?= (int) $region['id'] ?>"<?= $checked('region_id', $region['id']) ?>>
                        <span><?= e(SurveyService::localizedName($region)) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($errors['region_id'])): ?><p class="field-error"><?= e($errors['region_id']) ?></p><?php endif; ?>

            <span class="label"><?= e(t('branch')) ?></span>
            <input type="search" id="branch-search" class="branch-search" placeholder="<?= e(t('search_branch')) ?>" autocomplete="off" hidden>
            <div id="branch-choices" class="choice-row" data-selected="<?= e($val('branch_id')) ?>" data-page-size="10"></div>
            <nav id="branch-pager" class="pager branch-pager" hidden aria-label="<?= e(t('pagination')) ?>"></nav>
            <p id="branch-hint" class="muted" data-empty="<?= e(t('no_branches')) ?>"><?= e(t('select_branch')) ?></p>
            <?php if (!empty($errors['branch_id'])): ?><p class="field-error"><?= e($errors['branch_id']) ?></p><?php endif; ?>
            <script type="application/json" id="branches-data"><?= json_encode($branchPayload, JSON_UNESCAPED_UNICODE) ?></script>
        </section>

        <section class="card">
            <h2><?= e(t('visit_data')) ?></h2>
            <div class="grid-2">
                <label class="field">
                    <span class="label"><?= e(t('name')) ?></span>
                    <input type="text" name="name" autocomplete="name" value="<?= e($val('name')) ?>" required>
                    <?php if (!empty($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
                </label>
                <label class="field">
                    <span class="label"><?= e(t('phone')) ?></span>
                    <input type="tel" name="phone" inputmode="numeric" placeholder="<?= e(t('phone_placeholder')) ?>" value="<?= e($val('phone')) ?>" required>
                    <?php if (!empty($errors['phone'])): ?><span class="field-error"><?= e($errors['phone']) ?></span><?php endif; ?>
                </label>
                <label class="field">
                    <span class="label"><?= e(t('visit_date')) ?></span>
                    <input type="date" name="visit_date" value="<?= e($val('visit_date')) ?>" required>
                    <?php if (!empty($errors['visit_date'])): ?><span class="field-error"><?= e($errors['visit_date']) ?></span><?php endif; ?>
                </label>
                <label class="field">
                    <span class="label"><?= e(t('visit_time')) ?></span>
                    <input type="time" name="visit_time" value="<?= e($val('visit_time')) ?>" required>
                    <?php if (!empty($errors['visit_time'])): ?><span class="field-error"><?= e($errors['visit_time']) ?></span><?php endif; ?>
                </label>
            </div>
        </section>

        <section class="card">
            <h2><?= e(t('ratings_title')) ?></h2>
            <?php foreach ($questions as $question): ?>
                <?php
                $qid = (int) $question['id'];
                $qType = SurveyService::questionType($question);
                $qOptions = SurveyService::questionOptions($question);
                $parsed = SurveyService::parseAnswer($question, $answerVal($qid));
                $extraOptions = SurveyService::extraOptions($question);
                $showExtra = SurveyService::choiceNeedsExtra($question, $parsed['choice']);
                $showFollowExtra = $extraOptions && SurveyService::followNeedsExtra($extraOptions, $parsed['follow'] ?? '');
                ?>
                <div class="field question-block"<?= !empty($question['is_required']) ? ' data-required="1"' : '' ?>>
                    <span class="label">
                        <?= e(SurveyService::localizedQuestion($question)) ?>
                        <?php if (empty($question['is_required'])): ?><small class="muted"><?= e(t('optional')) ?></small><?php endif; ?>
                    </span>
                    <?php if ($qType === 'choice' && $qOptions): ?>
                        <div class="choice-row question-choices">
                            <?php foreach ($qOptions as $option): ?>
                                <?php $optVal = (string) ($option['value'] ?? ''); ?>
                                <label class="choice">
                                    <input
                                        type="radio"
                                        name="answers[<?= $qid ?>]"
                                        value="<?= e($optVal) ?>"
                                        <?= $parsed['choice'] === $optVal ? ' checked' : '' ?>
                                        <?= !empty($option['has_extra']) ? ' data-extra-trigger="1"' : '' ?>
                                        <?= !empty($question['is_required']) ? ' required' : '' ?>
                                    >
                                    <span><?= e(SurveyService::optionLabel($option)) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!empty($errors['answers'][$qid])): ?><p class="field-error"><?= e($errors['answers'][$qid]) ?></p><?php endif; ?>
                        <div class="question-extra" data-extra-for="answers[<?= $qid ?>]" data-follow-name="answers_follow[<?= $qid ?>]" <?= $showExtra ? '' : ' hidden' ?>>
                            <?php if ($extraOptions): ?>
                                <span class="label"><?= e(t('inconvenience_source')) ?> <small class="muted"><?= e(t('optional')) ?></small></span>
                                <div class="choice-row question-choices">
                                    <?php foreach ($extraOptions as $option): ?>
                                        <?php $optVal = (string) ($option['value'] ?? ''); ?>
                                        <label class="choice">
                                            <input
                                                type="radio"
                                                name="answers_follow[<?= $qid ?>]"
                                                value="<?= e($optVal) ?>"
                                                <?= ($parsed['follow'] ?? '') === $optVal ? ' checked' : '' ?>
                                                <?= !empty($option['has_extra']) ? ' data-extra-trigger="1"' : '' ?>
                                            >
                                            <span><?= e(SurveyService::optionLabel($option)) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <label class="question-follow-extra" <?= $showFollowExtra ? '' : ' hidden' ?>>
                                    <span class="label"><?= e(t('explain_note')) ?> <small class="muted"><?= e(t('optional')) ?></small></span>
                                    <textarea name="answers_extra[<?= $qid ?>]" rows="3" placeholder="<?= e(t('answer_placeholder')) ?>"><?= e($parsed['extra']) ?></textarea>
                                </label>
                            <?php else: ?>
                                <label>
                                    <span class="label"><?= e(t('explain_note')) ?></span>
                                    <textarea name="answers_extra[<?= $qid ?>]" rows="3" placeholder="<?= e(t('answer_placeholder')) ?>"><?= e($parsed['extra']) ?></textarea>
                                    <?php if (!empty($errors['answers_extra'][$qid])): ?><span class="field-error"><?= e($errors['answers_extra'][$qid]) ?></span><?php endif; ?>
                                </label>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <textarea name="answers[<?= $qid ?>]" rows="3" placeholder="<?= e(t('answer_placeholder')) ?>"<?= !empty($question['is_required']) ? ' required' : '' ?>><?= e($answerVal($qid)) ?></textarea>
                        <?php if (!empty($errors['answers'][$qid])): ?><span class="field-error"><?= e($errors['answers'][$qid]) ?></span><?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php if ($invoiceAfterId !== null && $qid === $invoiceAfterId): ?>
                    <div class="field question-block invoice-block">
                        <?php $renderPhotoField('invoice', 'invoice[]', t('invoice_label'), 4, false); ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($invoiceAfterId === null): ?>
                <div class="field question-block invoice-block">
                    <?php $renderPhotoField('invoice', 'invoice[]', t('invoice_label'), 4, false); ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2><?= e(t('photos')) ?></h2>
            <?php $renderPhotoField('photos', 'photos[]', t('photos_label'), (int) $GLOBALS['config']['upload_max_files']); ?>
        </section>

        <div class="actions">
            <button type="submit" class="btn-primary"><?= e(t('submit')) ?></button>
        </div>
    </form>
</div>
<script src="<?= e(url('assets/js/survey.js')) ?>?v=<?= is_file(PUBLIC_PATH . '/assets/js/survey.js') ? filemtime(PUBLIC_PATH . '/assets/js/survey.js') : time() ?>"></script>
<?php
render_layout_end();
