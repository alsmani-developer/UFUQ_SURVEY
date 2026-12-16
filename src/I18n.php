<?php

final class I18n
{
    private static array $strings = [];
    private static string $locale = 'ar';

    public static function init(): void
    {
        $locale = $_SESSION['locale'] ?? 'ar';
        if (!in_array($locale, ['ar', 'en'], true)) {
            $locale = 'ar';
        }
        $_SESSION['locale'] = $locale;
        self::$locale = $locale;
        $file = BASE_PATH . '/lang/' . $locale . '.php';
        self::$strings = is_file($file) ? require $file : [];
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    public static function dir(): string
    {
        return self::$locale === 'ar' ? 'rtl' : 'ltr';
    }

    public static function t(string $key): string
    {
        return self::$strings[$key] ?? $key;
    }
}

function t(string $key): string
{
    return I18n::t($key);
}
