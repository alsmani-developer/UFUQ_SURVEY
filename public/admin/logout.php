<?php

require dirname(__DIR__, 2) . '/src/bootstrap.php';

$locale = $_SESSION['locale'] ?? 'ar';
Auth::logout();
session_start();
$_SESSION['locale'] = $locale;
I18n::init();
redirect('admin/login.php');
