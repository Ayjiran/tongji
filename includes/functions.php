<?php
/**
 * 通用函数库
 */

define('HYS_ACTIVATION_CODE', '547266');

function hys_is_activated() {
    $db = HYS_DB::getInstance();
    $row = $db->fetchRow("SELECT `value` FROM hys_settings WHERE `key` = 'activated'");
    if (!$row || empty($row->value)) return false;
    $expected = md5(HYS_ACTIVATION_CODE . hys_get_domain());
    return $row->value === $expected;
}

function hys_can_add_site($userId) {
    if (hys_is_activated()) return true;
    $db = HYS_DB::getInstance();
    $count = $db->fetchVar("SELECT COUNT(*) FROM hys_sites WHERE user_id = ?", [$userId]);
    return $count < 1;
}

function hys_get_domain() {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    return preg_replace('/^www\./', '', $host);
}

function hys_csrf_token() {
    if (empty($_SESSION['hys_csrf'])) {
        $_SESSION['hys_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['hys_csrf'];
}

function hys_verify_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    return !empty($token) && hash_equals($_SESSION['hys_csrf'] ?? '', $token);
}

function hys_json_response($success, $data = [], $message = '') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => $success, 'data' => $data, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function hys_esc($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * h() — hys_esc() 的便捷别名，供页面模板使用
 */
function h($str) {
    return hys_esc($str);
}

function hys_require_login() {
    $auth = new HYS_Auth(HYS_DB::getInstance());
    if (!$auth->isLoggedIn()) {
        hys_json_response(false, [], '未登录');
    }
}

function hys_require_admin() {
    hys_require_login();
}

function hys_is_post() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function hys_is_get() {
    return $_SERVER['REQUEST_METHOD'] === 'GET';
}

function hys_is_ajax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// ===== 数据库自动迁移（兼容旧安装） =====

function hys_ensure_columns() {
    $db = HYS_DB::getInstance();
    $pdo = $db->getPDO();

    // hys_users.avatar
    try { $pdo->exec("ALTER TABLE hys_users ADD COLUMN avatar VARCHAR(500) NOT NULL DEFAULT ''"); } catch (\Exception $e) {}

    // hys_sites.user_id
    try { $pdo->exec("ALTER TABLE hys_sites ADD COLUMN user_id INT UNSIGNED NOT NULL DEFAULT 0"); } catch (\Exception $e) {}
    try { $pdo->exec("CREATE INDEX idx_user_id ON hys_sites (user_id)"); } catch (\Exception $e) {}

    // hys_registrations 表
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS hys_registrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            ip VARCHAR(45) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            INDEX idx_ip_created (ip, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (\Exception $e) {}

    // hys_stats_stats.country / region / city （兼容旧表无这些列）
    try { $pdo->exec("ALTER TABLE hys_stats_stats ADD COLUMN country VARCHAR(100) NOT NULL DEFAULT ''"); } catch (\Exception $e) {}
    try { $pdo->exec("ALTER TABLE hys_stats_stats ADD COLUMN region VARCHAR(100) NOT NULL DEFAULT ''"); } catch (\Exception $e) {}
    try { $pdo->exec("ALTER TABLE hys_stats_stats ADD COLUMN city VARCHAR(100) NOT NULL DEFAULT ''"); } catch (\Exception $e) {}

    // hys_stats_stats.search_keyword
    try { $pdo->exec("ALTER TABLE hys_stats_stats ADD COLUMN search_keyword VARCHAR(200) NOT NULL DEFAULT ''"); } catch (\Exception $e) {}
}

// ===== IP 归属地查询 (ip2region) =====

function hys_ip2region($ip) {
    static $searcher = null;
    static $version  = null;

    if ($searcher === null) {
        require_once HYS_ROOT . '/includes/Ip2Region.php';
        $dbFile = HYS_ROOT . '/includes/ip2region.xdb';
        if (!file_exists($dbFile)) {
            return ['country' => '', 'region' => '', 'city' => ''];
        }
        $version = \ip2region\xdb\IPv4::default();
        try {
            $searcher = \ip2region\xdb\Searcher::newWithFileOnly($version, $dbFile);
        } catch (\Exception $e) {
            $searcher = false;
        }
    }

    if ($searcher === false) {
        return ['country' => '', 'region' => '', 'city' => ''];
    }

    // 本地/内网 IP 直接跳过
    if ($ip === '0.0.0.0' || $ip === '127.0.0.1' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return ['country' => '', 'region' => '本地网络', 'city' => ''];
    }

    try {
        $result = $searcher->search($ip);
    } catch (\Exception $e) {
        return ['country' => '', 'region' => '', 'city' => ''];
    }

    if (empty($result)) {
        return ['country' => '', 'region' => '未知', 'city' => ''];
    }

    // ip2region xdb v2 返回格式: 国家|省份|城市|ISP|国家代码
    // 例如: 中国|吉林省|长春市|电信|CN
    $parts = explode('|', $result);

    $country = $parts[0] ?? '';
    if ($country === '0') $country = '';

    // region = 省份（索引 1）
    $region = $parts[1] ?? '';
    if ($region === '0') $region = '未知';

    // city = 城市（索引 2）
    $city = $parts[2] ?? '';
    if ($city === '0') $city = '';

    return [
        'country' => $country,
        'region'  => $region,
        'city'    => $city,
    ];
}
