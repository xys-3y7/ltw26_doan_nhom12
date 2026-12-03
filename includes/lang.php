<?php
declare(strict_types=1);

const DEFAULT_LANG = 'vi';

function supported_langs(): array
{
    return [
        'vi' => ['code' => 'vi', 'short' => 'VI', 'label' => 'Tiếng Việt'],
        'th' => ['code' => 'th', 'short' => 'TH', 'label' => 'ภาษาไทย'],
        'en' => ['code' => 'en', 'short' => 'EN', 'label' => 'English'],
        'lo' => ['code' => 'lo', 'short' => 'LO', 'label' => 'ພາສາລາວ'],
    ];
}

function lang_init(): string
{
    static $resolved = null;
    if ($resolved !== null) {
        return $resolved;
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $langs = supported_langs();
    $requested = $_GET['lang'] ?? null;

    if (is_string($requested) && isset($langs[$requested])) {
        $_SESSION['lang'] = $requested;
        if (!headers_sent()) {
            setcookie('hsv_lang', $requested, [
                'expires'  => time() + 86400 * 30,
                'path'     => '/',
                'samesite' => 'Lax',
            ]);
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $uri = $_SERVER['REQUEST_URI'] ?? '/';
                $parts = parse_url($uri);
                $path = $parts['path'] ?? '/';
                $query = [];
                if (!empty($parts['query'])) {
                    parse_str($parts['query'], $query);
                }
                unset($query['lang']);
                $target = $path . (!empty($query) ? '?' . http_build_query($query) : '');
                header('Location: ' . $target);
                exit;
            }
        }
        $resolved = $requested;
        return $resolved;
    }

    $candidate = $_SESSION['lang'] ?? $_COOKIE['hsv_lang'] ?? DEFAULT_LANG;
    $resolved = isset($langs[$candidate]) ? $candidate : DEFAULT_LANG;
    $_SESSION['lang'] = $resolved;
    return $resolved;
}

function current_lang(): string
{
    return lang_init();
}

function lang_switch_url(string $langCode): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $parts = parse_url($uri);
    $path = $parts['path'] ?? '/';
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    $query['lang'] = $langCode;
    return $path . '?' . http_build_query($query);
}

function load_translations(string $lang): array
{
    static $cache = [];
    if (isset($cache[$lang])) {
        return $cache[$lang];
    }

    $file = __DIR__ . '/lang/' . $lang . '.php';
    if (is_file($file)) {
        $data = require $file;
        if (is_array($data)) {
            return $cache[$lang] = $data;
        }
    }
    return $cache[$lang] = [];
}

function t(string $key, array $params = []): string
{
    $lang = current_lang();
    $dict = load_translations($lang);
    $text = $dict[$key] ?? null;

    if ($text === null && $lang !== DEFAULT_LANG) {
        $fallback = load_translations(DEFAULT_LANG);
        $text = $fallback[$key] ?? null;
    }

    if ($text === null) {
        $text = $key;
    }

    if (!empty($params)) {
        $replace = [];
        foreach ($params as $k => $v) {
            $replace[':' . $k] = (string)$v;
        }
        $text = strtr($text, $replace);
    }

    return $text;
}

function te(string $key, array $params = []): string
{
    return e(t($key, $params));
}
