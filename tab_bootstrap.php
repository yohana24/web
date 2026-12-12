<?php
// Per-tab session bootstrap.
// Each browser tab gets its own session namespace via ?sid=... (stored in sessionStorage by JS).
// This prevents admin/staff/user/guest logins in different tabs from overwriting each other.

$TAB_SID_FROM_REQUEST = false;

if (session_status() === PHP_SESSION_NONE) {
    $sid = '';
    if (isset($_GET['sid'])) $sid = (string)$_GET['sid'];
    elseif (isset($_POST['sid'])) $sid = (string)$_POST['sid'];

    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[A-Za-z0-9_-]{16,64}$/', $sid)) {
        // Allow custom tab session IDs (strict_mode would reject unknown IDs).
        ini_set('session.use_strict_mode', '0');
        ini_set('session.use_only_cookies', '0');
        session_id($sid);
        $TAB_SID_FROM_REQUEST = true;
    }

    session_start();
}

$TAB_SID = session_id();

if (!function_exists('cafe_sid')) {
    function cafe_sid(): string {
        global $TAB_SID;
        $sid = $TAB_SID ?? session_id();
        return is_string($sid) ? $sid : '';
    }
}

if (!function_exists('cafe_url')) {
    function cafe_url(string $path): string {
        $sid = cafe_sid();
        if ($sid === '') return $path;
        $sep = (strpos($path, '?') === false) ? '?' : '&';
        return $path . $sep . 'sid=' . rawurlencode($sid);
    }
}
