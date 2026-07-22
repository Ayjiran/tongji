<?php
/**
 * 幻隐网站统计 - 追踪脚本生成端点
 * 纯 PHP 文件，Nginx/Apache 均可靠解析，不会返回源码
 */

define('HYS_ROOT', dirname(__DIR__));
require_once HYS_ROOT . '/config.php';
require_once HYS_ROOT . '/includes/db.php';
require_once HYS_ROOT . '/includes/functions.php';
require_once HYS_ROOT . '/includes/Site.php';

header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$db      = HYS_DB::getInstance();
$siteMgr = new HYS_Site($db);
$siteKey = $_GET['key'] ?? '';

if (empty($siteKey) || !$siteMgr->getByKey($siteKey)) {
    echo '/* Invalid site key */';
    exit;
}

$apiUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/track.php';

$template = file_get_contents(HYS_ROOT . '/assets/js/tracker.js');
echo str_replace(
    ['<?php echo $site_key; ?>', '<?php echo $api_url; ?>'],
    [$siteKey, $apiUrl],
    $template
);
