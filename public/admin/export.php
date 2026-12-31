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

$rows = SurveyService::exportRows($filters);
$questions = SurveyService::questions(false);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="ufuq-surveys-' . date('Y-m-d') . '.csv"');
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
$headers = [
    'id', 'name', 'phone', 'brand_ar', 'brand_en', 'region_ar', 'region_en',
    'branch_ar', 'branch_en', 'visit_date', 'visit_time',
];
foreach ($questions as $q) {
    $headers[] = $q['title_ar'];
}
$headers[] = 'photos';
$headers[] = 'locale';
$headers[] = 'created_at';
fputcsv($out, $headers);

foreach ($rows as $row) {
    $line = [
        $row['id'],
        $row['name'],
        $row['phone'],
        $row['brand_ar'],
        $row['brand_en'],
        $row['region_ar'],
        $row['region_en'],
        $row['branch_ar'] ?? '',
        $row['branch_en'] ?? '',
        $row['visit_date'],
        $row['visit_time'],
    ];
    $answers = $row['answers'] ?? [];
    foreach ($questions as $q) {
        $line[] = $answers[(int) $q['id']] ?? '';
    }
    $line[] = $row['photo_count'];
    $line[] = $row['locale'];
    $line[] = $row['created_at'];
    fputcsv($out, $line);
}
fclose($out);
exit;
