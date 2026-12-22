<?php

declare(strict_types=1);

$secret = 'ufuq-restore-7c2e91ab';
$provided = (string) ($_POST['k'] ?? $_GET['k'] ?? '');
if (!hash_equals($secret, $provided)) {
    http_response_code(404);
    exit;
}

$allowed = [
    '9e7297d567e77349a60a63bdab6b0624.jpg',
    'cfe28374bee704b11e959cdf50d66bbf.jpg',
    '0fc061684d495a6abd35d4a010edf4fa.jpg',
    'df55cd75eb20a2d4b02c027abdddc6b9.jpg',
    '28c997dbf09378226a2bb9b0b8656e2b.jpg',
    'e9d6298200a61029f8c37cfc8068d676.jpg',
    '44eaa5190bb01ddc358c9a30e8c17d1b.jpg',
    'e6be6cacf19083d9b4bf1dd969f100cf.jpg',
    'd297b28e2d7b8e75bc03ee22c7690288.jpg',
    '5ec1f130c9a42cd8b2874fdca692eb93.jpg',
    '549a9b02207018f14beb0a30e1d928b9.jpg',
    'deead51624aa7add0f19c0c33b84eba0.jpg',
    'ed62bf1db6e429459213ded0a53e6f11.jpg',
    '58df51af99d2a528a8b01e2a06a10971.jpg',
];

$dir = __DIR__ . '/uploads/surveys';
if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
    http_response_code(500);
    echo 'mkdir-failed';
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo 'ready';
    exit;
}

$name = (string) ($_POST['filename'] ?? '');
if (!in_array($name, $allowed, true)) {
    http_response_code(400);
    echo 'bad-name';
    exit;
}

if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    http_response_code(400);
    echo 'missing-file';
    exit;
}

$dest = $dir . '/' . $name;
if (!move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
    http_response_code(500);
    echo 'save-failed';
    exit;
}

echo 'saved ' . $name . ' ' . filesize($dest);
