<?php
/**
 * 幻隐网站统计系统 v2.0.0
 * 独立版 - 入口路由
 */

define('HYS_VERSION', '2.0.0');
define('HYS_ROOT', __DIR__);
define('HYS_CONFIG', HYS_ROOT . '/config.php');
define('HYS_LOCK', HYS_ROOT . '/install.lock');

// 检查是否已安装（仅以 install.lock 为准，config.php 由用户手动提供）
if (!file_exists(HYS_LOCK)) {
    header('Location: install.php');
    exit;
}

require_once HYS_CONFIG;
require_once HYS_ROOT . '/includes/db.php';
require_once HYS_ROOT . '/includes/auth.php';
require_once HYS_ROOT . '/includes/functions.php';
require_once HYS_ROOT . '/includes/Stats.php';
require_once HYS_ROOT . '/includes/Site.php';

session_start();

// API track-script.php / api/track.js — 在登录检查之前拦截，确保返回 JS 而非 HTML
// Nginx 正确解析 .php 扩展名；同时兼容旧版 /api/track.js 链接（URL 重写场景）
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if ($requestUri && (
    strpos($requestUri, '/api/track-script.php') !== false ||
    strpos($requestUri, '/api/track.js') !== false
)) {
    require HYS_ROOT . '/api/track-script.php';
    exit;
}

$db   = HYS_DB::getInstance();
$auth = new HYS_Auth($db);

// 自动迁移缺失字段（兼容旧安装）
hys_ensure_columns();

// 路由
$page = $_GET['page'] ?? 'dashboard';
$public_pages = ['login', 'logout', 'activate', 'register'];

if (!in_array($page, $public_pages) && !$auth->isLoggedIn()) {
    header('Location: ?page=login');
    exit;
}

switch ($page) {
    case 'login':
        require HYS_ROOT . '/pages/login.php';
        break;
    case 'logout':
        $auth->logout();
        header('Location: ?page=login');
        exit;
    case 'activate':
        require HYS_ROOT . '/pages/activate.php';
        break;
    case 'dashboard':
        require HYS_ROOT . '/pages/dashboard.php';
        break;
    case 'sites':
        require HYS_ROOT . '/pages/sites.php';
        break;
    case 'site-stats':
        require HYS_ROOT . '/pages/site-stats.php';
        break;
    case 'settings':
        require HYS_ROOT . '/pages/settings.php';
        break;
    case 'compare':
        if (!hys_is_activated()) { header('Location: ?page=activate'); exit; }
        require HYS_ROOT . '/pages/compare.php';
        break;
    case 'data-manage':
        if (!hys_is_activated()) { header('Location: ?page=activate'); exit; }
        require HYS_ROOT . '/pages/data-manage.php';
        break;
    case 'about':
        require HYS_ROOT . '/pages/about.php';
        break;
    case 'register':
        require HYS_ROOT . '/pages/register.php';
        break;
    case 'admin':
        require HYS_ROOT . '/pages/admin.php';
        break;
    default:
        require HYS_ROOT . '/pages/dashboard.php';
}
