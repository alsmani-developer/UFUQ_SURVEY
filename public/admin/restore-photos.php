<?php

require dirname(__DIR__, 2) . '/src/bootstrap.php';
Auth::requireLogin();

$known = [];
foreach (Database::pdo()->query('SELECT filename FROM survey_images') as $row) {
    $name = (string) ($row['filename'] ?? '');
    if ($name !== '' && preg_match('/^[a-zA-Z0-9._-]+$/', $name)) {
        $known[$name] = true;
    }
}

$dir = UploadService::dir();
if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
    http_response_code(500);
    echo 'mkdir-failed';
    exit;
}

if (isset($_GET['json'])) {
    header('Content-Type: application/json; charset=utf-8');
    $missing = [];
    $present = 0;
    foreach (array_keys($known) as $filename) {
        if (is_file($dir . '/' . $filename)) {
            $present++;
        } else {
            $missing[] = $filename;
        }
    }
    echo json_encode([
        'total' => count($known),
        'present' => $present,
        'missing' => $missing,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        http_response_code(400);
        echo 'csrf';
        exit;
    }
    $filename = (string) ($_POST['filename'] ?? '');
    if ($filename === '' || empty($known[$filename])) {
        http_response_code(400);
        echo 'unknown-file';
        exit;
    }
    if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
        http_response_code(400);
        echo 'missing-file';
        exit;
    }
    $dest = $dir . '/' . $filename;
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
        http_response_code(500);
        echo 'save-failed';
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo 'saved ' . $filename;
    exit;
}

$missing = 0;
foreach (array_keys($known) as $filename) {
    if (!is_file($dir . '/' . $filename)) {
        $missing++;
    }
}

render_layout_start('Restore photos', true);
?>
<div class="wrap">
    <section class="card">
        <h2>Survey photos</h2>
        <p>Stored files: <?= count($known) - $missing ?> / <?= count($known) ?></p>
        <p>Missing files: <?= (int) $missing ?></p>
        <p><a class="btn" href="<?= e(url('admin/index.php')) ?>"><?= e(t('back')) ?></a></p>
    </section>
</div>
<?php
render_layout_end();
