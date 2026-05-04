<?php
// Upgrade V10 helper: system settings + LAN QR base URL support.

if (!function_exists('settings_ready')) {
    function settings_ready($conn) {
        return function_exists('table_exists') && table_exists($conn, 'system_settings');
    }
}

if (!function_exists('get_setting')) {
    function get_setting($conn, $key, $default = '') {
        if (!settings_ready($conn)) return $default;
        $stmt = prepared_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key=? LIMIT 1", "s", [$key]);
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? (string)$row['setting_value'] : $default;
    }
}

if (!function_exists('set_setting')) {
    function set_setting($conn, $key, $value, $description = '') {
        if (!settings_ready($conn)) return false;
        prepared_query(
            $conn,
            "INSERT INTO system_settings (setting_key, setting_value, description) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value), description=VALUES(description), updated_at=CURRENT_TIMESTAMP",
            "sss",
            [$key, $value, $description]
        );
        return true;
    }
}

if (!function_exists('detect_current_base_url')) {
    function detect_current_base_url() {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return rtrim($scheme . '://' . $host . APP_URL, '/');
    }
}

if (!function_exists('smart_base_url')) {
    function smart_base_url($conn = null) {
        $configured = '';
        if ($conn) {
            $configured = trim(get_setting($conn, 'base_url', ''));
        }
        if ($configured !== '') return rtrim($configured, '/');
        return detect_current_base_url();
    }
}
?>
