<?php
/**
 * Tiny i18n helper.
 * - Detects current language from session > cookie > default 'en'
 * - Loads strings from /includes/lang/<code>.php (returns key=>value array)
 * - t($key, $params=[]) returns the translated string with {placeholder} interpolation
 * - lang_dir() returns 'rtl' for Arabic, 'ltr' otherwise
 */

const SUPPORTED_LANGS = ['en' => 'English', 'ar' => 'العربية'];
const DEFAULT_LANG    = 'en';

function current_lang(): string {
    static $cached = null;
    if ($cached !== null) return $cached;

    $lang = $_SESSION['lang'] ?? ($_COOKIE['lang'] ?? DEFAULT_LANG);
    if (!isset(SUPPORTED_LANGS[$lang])) $lang = DEFAULT_LANG;
    $cached = $lang;
    return $lang;
}

function set_lang(string $code): void {
    if (!isset(SUPPORTED_LANGS[$code])) return;
    $_SESSION['lang'] = $code;
    setcookie('lang', $code, [
        'expires'  => time() + 60 * 60 * 24 * 365,
        'path'     => '/',
        'samesite' => 'Lax',
    ]);
}

function lang_dir(): string {
    return current_lang() === 'ar' ? 'rtl' : 'ltr';
}

function lang_strings(?string $code = null): array {
    static $loaded = [];
    $code = $code ?: current_lang();
    if (isset($loaded[$code])) return $loaded[$code];

    $file = __DIR__ . '/lang/' . $code . '.php';
    $loaded[$code] = is_file($file) ? require $file : [];
    return $loaded[$code];
}

function t(string $key, array $params = []): string {
    $strings = lang_strings();
    $value = $strings[$key] ?? null;
    if ($value === null) {
        // Fallback to English if missing
        $en = lang_strings('en');
        $value = $en[$key] ?? $key;
    }
    foreach ($params as $k => $v) {
        $value = str_replace('{' . $k . '}', (string)$v, $value);
    }
    return $value;
}

/** Echo + escape shortcut. */
function te(string $key, array $params = []): void {
    echo htmlspecialchars(t($key, $params), ENT_QUOTES, 'UTF-8');
}
