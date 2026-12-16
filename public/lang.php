<?php

require dirname(__DIR__) . '/src/bootstrap.php';

$lang = $_GET['lang'] ?? 'ar';
$_SESSION['locale'] = $lang === 'en' ? 'en' : 'ar';

$back = $_GET['back'] ?? '';
if (!is_string($back) || $back === '' || !str_starts_with($back, '/') || str_starts_with($back, '//')) {
    $back = url('index.php');
}
header('Location: ' . $back);
exit;
