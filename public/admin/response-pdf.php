<?php

require dirname(__DIR__, 2) . '/src/bootstrap.php';
Auth::requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$row = $id ? SurveyService::find($id) : null;
if (!$row) {
    redirect('admin/index.php');
}

$includeClient = (string) ($_GET['client'] ?? '') === '1';

try {
    PdfService::downloadSurvey($row, $includeClient);
} catch (Throwable $e) {
    render_layout_start(t('export_pdf'), true);
    echo '<div class="wrap"><p class="flash-error banner">' . e(t('pdf_error')) . '</p>';
    echo '<p><a class="btn" href="' . e(url('admin/response.php?id=' . $id)) . '">' . e(t('back')) . '</a></p></div>';
    render_layout_end();
}
