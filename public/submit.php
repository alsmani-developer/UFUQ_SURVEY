<?php

require dirname(__DIR__) . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

if (!csrf_verify()) {
    $_SESSION['form_banner'] = t('csrf_error');
    redirect('index.php');
}

try {
    $brands = SurveyService::brands();
    $regions = SurveyService::regions();
    $branches = SurveyService::branches();
    $questions = SurveyService::questions();
} catch (Throwable $e) {
    $_SESSION['form_banner'] = t('db_error');
    redirect('index.php');
}

$brandIds = array_map('intval', array_column($brands, 'id'));
$regionIds = array_map('intval', array_column($regions, 'id'));

$answers = SurveyService::postedAnswers($_POST, $questions);

$old = [
    'brand_id' => $_POST['brand_id'] ?? '',
    'region_id' => $_POST['region_id'] ?? '',
    'branch_id' => $_POST['branch_id'] ?? '',
    'name' => $_POST['name'] ?? '',
    'phone' => $_POST['phone'] ?? '',
    'visit_date' => $_POST['visit_date'] ?? '',
    'visit_time' => $_POST['visit_time'] ?? '',
    'answers' => $answers,
];

$errors = SurveyService::validate($old, $brandIds, $regionIds, $branches, $questions);

$hasUpload = static function (string $field): bool {
    if (empty($_FILES[$field]) || !is_array($_FILES[$field])) {
        return false;
    }
    $names = $_FILES[$field]['name'] ?? [];
    if (is_array($names)) {
        foreach ($names as $i => $name) {
            if (($name ?? '') !== '' && (int) ($_FILES[$field]['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                return true;
            }
        }
        return false;
    }
    return $names !== '';
};

$upload = ['ok' => true, 'files' => [], 'errors' => []];
$invoiceUpload = ['ok' => true, 'files' => [], 'errors' => []];

if ($hasUpload('photos')) {
    $upload = UploadService::store(
        $_FILES['photos'],
        (int) $GLOBALS['config']['upload_max_bytes'],
        (int) $GLOBALS['config']['upload_max_files']
    );
    if (!$upload['ok']) {
        $errors['photos'] = $upload['errors'][0] ?? t('submit_error');
    }
}

if ($hasUpload('invoice')) {
    $invoiceUpload = UploadService::store(
        $_FILES['invoice'],
        (int) $GLOBALS['config']['upload_max_bytes'],
        4
    );
    if (!$invoiceUpload['ok']) {
        $errors['invoice'] = $invoiceUpload['errors'][0] ?? t('submit_error');
    }
} else {
    $errors['invoice'] = t('invoice_required');
}

if ($errors) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_old'] = $old;
    foreach (array_merge($upload['files'], $invoiceUpload['files']) as $file) {
        @unlink(UploadService::dir() . '/' . $file['filename']);
    }
    if (!empty($errors['photos'])) {
        $_SESSION['form_banner'] = $errors['photos'];
    } elseif (!empty($errors['invoice']) && $errors['invoice'] !== t('invoice_required')) {
        $_SESSION['form_banner'] = $errors['invoice'];
    }
    redirect('index.php');
}

$noteFiles = $upload['files'];
$invoiceFiles = [];
foreach ($invoiceUpload['files'] as $file) {
    $file['kind'] = 'invoice';
    $invoiceFiles[] = $file;
}

try {
    SurveyService::create($old, array_merge($noteFiles, $invoiceFiles), $questions);
} catch (Throwable $e) {
    foreach (array_merge($noteFiles, $invoiceFiles) as $file) {
        @unlink(UploadService::dir() . '/' . $file['filename']);
    }
    $_SESSION['form_old'] = $old;
    $_SESSION['form_banner'] = t('submit_error');
    redirect('index.php');
}

$_SESSION['survey_thanks'] = true;
redirect('thank-you.php');
