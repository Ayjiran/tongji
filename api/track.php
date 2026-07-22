<?php
/**
 * 追踪端点 - 接收来自被统计网站的数据
 */
define('HYS_ROOT', dirname(__DIR__));
require_once HYS_ROOT . '/config.php';
require_once HYS_ROOT . '/includes/db.php';
require_once HYS_ROOT . '/includes/functions.php';
require_once HYS_ROOT . '/includes/Stats.php';
require_once HYS_ROOT . '/includes/Site.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$db      = HYS_DB::getInstance();
$siteMgr = new HYS_Site($db);

$siteKey = $_GET['key'] ?? ($_POST['key'] ?? '');
if (empty($siteKey)) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing site key']);
    exit;
}

$site = $siteMgr->getByKey($siteKey);
if (!$site) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid site key']);
    exit;
}

$stats = new HYS_Stats($db, $site->id);

$action = $_POST['action'] ?? 'collect';
$input = [
    'session_id'  => $_POST['session_id'] ?? '',
    'referer'     => $_POST['referer'] ?? '',
    'request_uri' => $_POST['request_uri'] ?? '/',
    'screen'      => $_POST['screen'] ?? '',
    'color'       => $_POST['color'] ?? '',
    'lang'        => $_POST['lang'] ?? '',
];

if ($action === 'update_session') {
    $stats->update_session($input);
} else {
    $stats->track_visit($input);
}

header('Content-Type: application/json');
echo json_encode(['success' => true]);
