<?php
require_once __DIR__ . '/tab_bootstrap.php';

$lang = trim((string)($_POST['lang'] ?? $_GET['lang'] ?? ''));
if (in_array($lang, ['en', 'ar'], true)) {
    $_SESSION['lang'] = $lang;
}

$back = $_SERVER['HTTP_REFERER'] ?? '';
if ($back === '') {
    $back = cafe_url('index.php');
} else {
    // ensure sid is preserved
    $parts = parse_url($back);
    if (is_array($parts)) {
        parse_str($parts['query'] ?? '', $q);
        if (empty($q['sid'])) {
            $sep = (strpos($back, '?') === false) ? '?' : '&';
            $back = $back . $sep . 'sid=' . rawurlencode(cafe_sid());
        }
    }
}

header('Location: ' . $back);
exit;
