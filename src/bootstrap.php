<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', BASE_PATH . '/public');

$configFile = BASE_PATH . '/src/config.php';
if (!is_file($configFile)) {
    $configFile = BASE_PATH . '/src/config.example.php';
}
$GLOBALS['config'] = require $configFile;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once BASE_PATH . '/src/Database.php';
require_once BASE_PATH . '/src/I18n.php';
require_once BASE_PATH . '/src/Auth.php';
require_once BASE_PATH . '/src/UploadService.php';
require_once BASE_PATH . '/src/SurveyService.php';
require_once BASE_PATH . '/src/Settings.php';
require_once BASE_PATH . '/src/PdfService.php';

I18n::init();

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function web_public_prefix(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $doc = rtrim(str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    if ($doc !== '' && is_file($doc . '/assets/css/app.css')) {
        $cached = '';
        return $cached;
    }
    if ($doc !== '' && is_file($doc . '/public/assets/css/app.css')) {
        $cached = '/public';
        return $cached;
    }
    $cached = '';
    return $cached;
}

function url(string $path = ''): string
{
    $base = rtrim((string) ($GLOBALS['config']['base_url'] ?? ''), '/');
    $path = ltrim($path, '/');
    $prefix = web_public_prefix();
    if ($prefix !== '' && $base !== '' && str_ends_with($base, $prefix)) {
        $prefix = '';
    }
    if ($base === '') {
        return ($prefix !== '' ? $prefix : '') . '/' . $path;
    }
    return $base . $prefix . '/' . $path;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $token = $_POST['_csrf'] ?? '';
    return is_string($token) && hash_equals($_SESSION['csrf'] ?? '', $token);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function place_name(array $row, string $arKey, string $enKey): string
{
    return I18n::locale() === 'en' ? (string) $row[$enKey] : (string) $row[$arKey];
}

function brand_logo_src(?string $filename): ?string
{
    if (!$filename) {
        return null;
    }
    $path = PUBLIC_PATH . '/uploads/brands/' . $filename;
    if (!is_file($path)) {
        return null;
    }
    return UploadService::brandUrl($filename);
}

function render_brand_logo(?string $filename, string $alt, string $class = 'brand-logo', ?array $brand = null): void
{
    $src = brand_logo_src($filename);
    if ($src) {
        echo '<span class="' . e($class) . '"><img src="' . e($src) . '" alt="' . e($alt) . '"></span>';
        return;
    }
    $letter = mb_substr($alt !== '' ? $alt : '•', 0, 1);
    echo '<span class="brand-logo-fallback ' . e($class) . '" aria-hidden="true">' . e($letter) . '</span>';
}

function contact_email(): string
{
    try {
        return Settings::contactEmail();
    } catch (Throwable $e) {
        return '';
    }
}

function locale_switch_href(string $locale): string
{
    $current = $_SERVER['REQUEST_URI'] ?? url('index.php');
    if (!is_string($current) || !str_starts_with($current, '/') || str_starts_with($current, '//')) {
        $current = url('index.php');
    }
    return url('lang.php?lang=' . $locale . '&back=' . rawurlencode($current));
}

function render_layout_start(string $title, bool $admin = false): void
{
    $GLOBALS['layout_admin'] = $admin;
    $dir = I18n::dir();
    $lang = I18n::locale();
    ?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>" translate="no" class="notranslate">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="google" content="notranslate">
    <meta http-equiv="Content-Language" content="<?= e($lang) ?>">
    <title><?= e($title) ?> · <?= e(t('app_short')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>?v=<?= is_file(PUBLIC_PATH . '/assets/css/app.css') ? filemtime(PUBLIC_PATH . '/assets/css/app.css') : time() ?>">
    <link rel="icon" href="<?= e(url('assets/img/logo.jpg')) ?>">
</head>
<body class="<?= $admin ? 'is-admin' : 'is-public' ?>">
<header class="site-header">
    <div class="wrap header-inner">
        <a class="brand" href="<?= e(url($admin ? 'admin/index.php' : 'index.php')) ?>">
            <span class="brand-mark">
                <img src="<?= e(url('assets/img/logo.jpg')) ?>" alt="<?= e(t('app_name')) ?>">
            </span>
            <span class="brand-copy">
                <strong><?= e($admin ? t('admin_title') : t('survey_title')) ?></strong>
                <small><?= e(t('app_name')) ?></small>
            </span>
        </a>
        <nav class="header-nav">
            <div class="lang-switch" role="group" aria-label="<?= e(t('lang_switch')) ?>">
                <a class="<?= $lang === 'ar' ? 'is-active' : '' ?>" href="<?= e(locale_switch_href('ar')) ?>" hreflang="ar" lang="ar">عربي</a>
                <a class="<?= $lang === 'en' ? 'is-active' : '' ?>" href="<?= e(locale_switch_href('en')) ?>" hreflang="en" lang="en">English</a>
            </div>
            <?php if ($admin && Auth::check()): ?>
                <a href="<?= e(url('admin/index.php')) ?>"><?= e(t('dashboard')) ?></a>
                <a href="<?= e(url('admin/places.php')) ?>"><?= e(t('places')) ?></a>
                <a href="<?= e(url('admin/questions.php')) ?>"><?= e(t('questions')) ?></a>
                <a href="<?= e(url('admin/settings.php')) ?>"><?= e(t('settings')) ?></a>
                <a href="<?= e(url('index.php')) ?>"><?= e(t('survey')) ?></a>
                <a href="<?= e(url('admin/logout.php')) ?>"><?= e(t('logout')) ?></a>
            <?php elseif ($admin): ?>
                <a href="<?= e(url('index.php')) ?>"><?= e(t('survey')) ?></a>
            <?php else: ?>
                <a href="<?= e(url('admin/login.php')) ?>"><?= e(t('admin')) ?></a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="site-main">
    <?php
}

function admin_flash_take(): array
{
    $flash = (string) ($_SESSION['admin_flash'] ?? '');
    $error = (string) ($_SESSION['admin_error'] ?? '');
    unset($_SESSION['admin_flash'], $_SESSION['admin_error']);
    return [$flash, $error];
}

function render_delete_response_modal(string $actionUrl): void
{
    ?>
    <div class="confirm-modal" id="delete-response-modal" hidden>
        <div class="confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="delete-response-title" aria-describedby="delete-response-body">
            <div class="confirm-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M4 7h16"></path>
                    <path d="M9 7V5h6v2"></path>
                    <path d="M7 7l1 13h8l1-13"></path>
                    <path d="M10 11v6M14 11v6"></path>
                </svg>
            </div>
            <h2 id="delete-response-title"><?= e(t('delete_response_title')) ?></h2>
            <p id="delete-response-body"><?= e(t('delete_response_body')) ?></p>
            <div class="confirm-meta">
                <div>
                    <span><?= e(t('name')) ?></span>
                    <b data-delete-name>—</b>
                </div>
                <div>
                    <span><?= e(t('phone')) ?></span>
                    <b data-delete-phone>—</b>
                </div>
                <div>
                    <span>#</span>
                    <b data-delete-id>—</b>
                </div>
            </div>
            <form method="post" action="<?= e($actionUrl) ?>" class="confirm-actions">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="" data-delete-id-input>
                <button class="btn" type="button" data-delete-cancel><?= e(t('delete_response_cancel')) ?></button>
                <button class="btn btn-danger" type="submit"><?= e(t('delete_response_confirm')) ?></button>
            </form>
        </div>
    </div>
    <script src="<?= e(url('assets/js/admin.js')) ?>?v=<?= is_file(PUBLIC_PATH . '/assets/js/admin.js') ? filemtime(PUBLIC_PATH . '/assets/js/admin.js') : time() ?>"></script>
    <?php
}

function render_pdf_client_modal(): void
{
    ?>
    <div class="confirm-modal" id="pdf-client-modal" hidden data-pdf-base="<?= e(url('admin/response-pdf.php')) ?>">
        <div class="confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="pdf-client-title" aria-describedby="pdf-client-body">
            <div class="confirm-icon is-neutral" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M7 3h7l5 5v13H7z"></path>
                    <path d="M14 3v5h5"></path>
                    <path d="M9 13h6M9 17h4"></path>
                </svg>
            </div>
            <h2 id="pdf-client-title"><?= e(t('pdf_client_title')) ?></h2>
            <p id="pdf-client-body"><?= e(t('pdf_client_body')) ?></p>
            <div class="confirm-actions">
                <button class="btn" type="button" data-pdf-client="0"><?= e(t('no')) ?></button>
                <button class="btn btn-dark" type="button" data-pdf-client="1"><?= e(t('yes')) ?></button>
            </div>
        </div>
    </div>
    <?php
}

function render_layout_end(): void
{
    ?>
</main>
<footer class="site-footer">
    <div class="wrap">
        <strong><?= e(t('app_name')) ?></strong>
        <?php $email = contact_email(); ?>
        <?php if ($email !== ''): ?>
            <a class="footer-email" href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
        <?php elseif (!empty($GLOBALS['layout_admin'])): ?>
            <a class="footer-email is-empty" href="<?= e(url('admin/settings.php')) ?>"><?= e(t('footer_email_empty')) ?></a>
        <?php endif; ?>
    </div>
</footer>
</body>
</html>
    <?php
}
