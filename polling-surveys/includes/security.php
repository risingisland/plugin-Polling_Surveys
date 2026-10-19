<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

/**
 * Generate CSRF token using GetSimple CE's native nonce if present,
 * or a stateless HMAC token keyed to the user's admin auth cookie.
 */
function gsps_get_token($action = 'admin_action') {
    // 1. Prefer native GetSimple CE nonce if available
    if (function_exists('create_nonce')) {
        return create_nonce($action);
    }

    // 2. Fallback to auth-cookie bound stateless token
    $salt = defined('GSUID') ? GSUID : (defined('GSADMINPATH') ? GSADMINPATH : 'gsps_fallback_key');
    $auth_seed = $_COOKIE['GS_ADMIN_USERNAME'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? 'gsps_seed');
    $time_slice = (int)(time() / 7200); // Valid for a 2-hour sliding window

    return hash_hmac('sha256', $action . '|' . $auth_seed . '|' . $time_slice, $salt);
}

/**
 * Verify CSRF token against GetSimple CE's native nonce or fallback HMAC.
 */
function gsps_verify_token($token, $action = 'admin_action') {
    if (empty($token) || !is_string($token)) {
        return false;
    }

    // 1. Verify native GetSimple CE nonce
    if (function_exists('check_nonce')) {
        if (check_nonce($token, $action)) {
            return true;
        }
    }

    // 2. Verify fallback stateless token (check current and previous 2-hour windows)
    $salt = defined('GSUID') ? GSUID : (defined('GSADMINPATH') ? GSADMINPATH : 'gsps_fallback_key');
    $auth_seed = $_COOKIE['GS_ADMIN_USERNAME'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? 'gsps_seed');
    $curr_slice = (int)(time() / 7200);

    for ($i = 0; $i <= 1; $i++) {
        $slice = $curr_slice - $i;
        $expected = hash_hmac('sha256', $action . '|' . $auth_seed . '|' . $slice, $salt);
        if (hash_equals($expected, $token)) {
            return true;
        }
    }

    return false;
}

function gsps_get_client_hash() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'UnknownUA';
    $salt = defined('GSUID') ? GSUID : 'gsps_salt';
    return hash('sha256', $ip . $ua . $salt);
}

function gsps_get_ip_hash() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $salt = defined('GSUID') ? GSUID : 'gsps_ip_salt';
    return hash('sha256', $ip . $salt);
}

function gsps_get_or_set_voter_cookie($prefix, $id) {
    $cookie_name = 'gsps_' . $prefix . '_' . (int)$id;
    if (!empty($_COOKIE[$cookie_name])) {
        return preg_replace('/[^a-f0-9]/', '', $_COOKIE[$cookie_name]);
    }
    $hash = hash('sha256', random_bytes(32) . microtime(true) . $id);
    $expires = time() + (86400 * 365);
    $path = '/';
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    if (!headers_sent()) {
        setcookie($cookie_name, $hash, [
            'expires'  => $expires,
            'path'     => $path,
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
    $_COOKIE[$cookie_name] = $hash;
    return $hash;
}

function gsps_sanitize_csv_cell($str) {
    $str = (string)$str;
    if (preg_match('/^[=\+\-@\t\r]/', $str)) {
        return "'" . $str;
    }
    return $str;
}