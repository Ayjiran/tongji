<?php
/**
 * AJAX API 处理
 */
define('HYS_ROOT', dirname(__DIR__));
require_once HYS_ROOT . '/config.php';
require_once HYS_ROOT . '/includes/db.php';
require_once HYS_ROOT . '/includes/auth.php';
require_once HYS_ROOT . '/includes/functions.php';
require_once HYS_ROOT . '/includes/Stats.php';
require_once HYS_ROOT . '/includes/Site.php';

session_start();

$db     = HYS_DB::getInstance();
$auth   = new HYS_Auth($db);
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

/**
 * 获取当前用户的站点 ID 列表（用于仪表盘数据隔离）
 * 管理员返回 null（不限），普通用户返回其站点 ID 数组
 */
function hys_get_user_site_ids($db, $auth) {
    if ($auth->isAdmin()) return null;
    $userId = $auth->getUserId();
    $siteMgr = new HYS_Site($db);
    $sites = $siteMgr->getAll($userId);
    $ids = [];
    foreach ($sites as $s) $ids[] = (int)$s->id;
    return $ids;
}

/**
 * 解析站点过滤参数，自动校验非管理员的所有权
 * 返回 [effectiveSiteId, allowedSiteIds]
 *  - effectiveSiteId: null 或有效的站点 ID（通过所有权校验后）
 *  - allowedSiteIds: null(管理员/不限) 或 int[]（用户站点 ID 列表）
 *  若 siteId 不属于当前用户，allowedSiteIds 返回 [-1] 阻断所有查询
 */
function hys_resolve_site_filter($db, $auth, $siteId) {
    if ($auth->isAdmin()) {
        return [$siteId ? (int)$siteId : null, null];
    }
    $userId = $auth->getUserId();
    $siteMgr = new HYS_Site($db);
    $userSites = $siteMgr->getAll($userId);
    $userSiteIds = [];
    foreach ($userSites as $s) $userSiteIds[] = (int)$s->id;

    if ($siteId) {
        if (!in_array((int)$siteId, $userSiteIds, true)) {
            return [null, [-1]]; // 阻断：无权访问
        }
        return [(int)$siteId, null];
    }
    return [null, $userSiteIds];
}

// 公开接口
$public_actions = ['hys_activate_license'];

if (!in_array($action, $public_actions) && !$auth->isLoggedIn()) {
    hys_json_response(false, [], '未登录');
}

switch ($action) {
    case 'hys_get_dashboard':
        $siteId = $_GET['site_id'] ?? null;
        $start  = $_GET['start'] ?? '';
        $end    = $_GET['end'] ?? '';
        list($siteId, $allowedIds) = hys_resolve_site_filter($db, $auth, $siteId);
        $stats  = new HYS_Stats($db, $siteId, $allowedIds);
        $today  = $stats->get_today_overview();
        $data = [
            'overview'      => $stats->get_overview($start, $end),
            'today'         => $today,
            'daily'         => $stats->get_daily_stats($start, $end),
            'browsers'      => $stats->get_browser_distribution($start, $end),
            'os'            => $stats->get_os_distribution($start, $end),
            'devices'       => $stats->get_device_distribution($start, $end),
            'top_pages'     => hys_is_activated() ? $stats->get_top_pages(15, $start, $end) : [],
            'hourly'        => hys_is_activated() ? $stats->get_hourly_distribution($start, $end) : [],
            'recent'        => $stats->get_recent_visits(50, $start, $end),
            'online'        => $stats->get_online_visitors(),
            'geo'           => $stats->get_geo_distribution($start, $end),
            'resolutions'   => $stats->get_resolution_stats($start, $end),
            'languages'     => $stats->get_language_stats($start, $end),
            'bots'          => $stats->get_bot_stats($start, $end),
            'visitor_ratio' => $stats->get_new_vs_returning($start, $end),
            'bounce_rate'   => $stats->get_bounce_rate($start, $end),
            'visit_paths'   => $stats->get_visit_paths(20, $start, $end),
            'loyalty'       => $stats->get_visitor_loyalty($start, $end),
            'peak_hour'     => $stats->get_peak_hour($start, $end),
            'activated'     => hys_is_activated(),
        ];
        hys_json_response(true, $data);
        break;

    case 'hys_get_today':
        $siteId = $_GET['site_id'] ?? null;
        list($siteId, $allowedIds) = hys_resolve_site_filter($db, $auth, $siteId);
        $stats  = new HYS_Stats($db, $siteId, $allowedIds);
        hys_json_response(true, $stats->get_today_overview());
        break;

    case 'hys_clean_data':
        $siteId = $_POST['site_id'] ?? null;
        list($siteId, $allowedIds) = hys_resolve_site_filter($db, $auth, $siteId);
        $stats  = new HYS_Stats($db, $siteId, $allowedIds);
        $result = $stats->delete_data($_POST['start'] ?? '', $_POST['end'] ?? '');
        hys_json_response(true, $result);
        break;

    case 'hys_export_csv':
        $siteId = $_GET['site_id'] ?? null;
        list($siteId, $allowedIds) = hys_resolve_site_filter($db, $auth, $siteId);
        $stats  = new HYS_Stats($db, $siteId, $allowedIds);
        $csv = $stats->export_csv($_GET['start'] ?? '', $_GET['end'] ?? '');
        if ($csv) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="huanyin-stats-' . date('Ymd-His') . '.csv"');
            echo $csv;
            exit;
        }
        hys_json_response(false, [], '没有数据可导出');
        break;

    case 'hys_get_compare':
        $siteId = $_GET['site_id'] ?? null;
        list($siteId, $allowedIds) = hys_resolve_site_filter($db, $auth, $siteId);
        $stats  = new HYS_Stats($db, $siteId, $allowedIds);
        hys_json_response(true, $stats->get_compare(
            $_GET['start1'] ?? '', $_GET['end1'] ?? '',
            $_GET['start2'] ?? '', $_GET['end2'] ?? ''
        ));
        break;

    case 'hys_get_geo':
        $siteId = $_GET['site_id'] ?? null;
        list($siteId, $allowedIds) = hys_resolve_site_filter($db, $auth, $siteId);
        $stats  = new HYS_Stats($db, $siteId, $allowedIds);
        hys_json_response(true, $stats->get_geo_distribution());
        break;

    case 'hys_get_region_stats':
        $siteId = $_GET['site_id'] ?? null;
        $start  = $_GET['start'] ?? '';
        $end    = $_GET['end'] ?? '';
        list($siteId, $allowedIds) = hys_resolve_site_filter($db, $auth, $siteId);
        $stats  = new HYS_Stats($db, $siteId, $allowedIds);
        hys_json_response(true, $stats->get_region_stats($siteId, $start, $end));
        break;

    case 'hys_get_recent_visits':
        $siteId = $_GET['site_id'] ?? null;
        $start  = $_GET['start'] ?? '';
        $end    = $_GET['end'] ?? '';
        $page   = (int)($_GET['page'] ?? 1);
        list($siteId, $allowedIds) = hys_resolve_site_filter($db, $auth, $siteId);
        $stats  = new HYS_Stats($db, $siteId, $allowedIds);
        hys_json_response(true, $stats->get_recent_visits(10, $start, $end, $page));
        break;

    case 'hys_get_sites_summary':
        $stats = new HYS_Stats($db);
        $userId = $auth->isAdmin() ? 0 : $auth->getUserId();
        hys_json_response(true, array_values($stats->get_sites_summary($userId)));
        break;

    case 'hys_get_referers':
        $siteId = $_GET['site_id'] ?? null;
        list($siteId, $allowedIds) = hys_resolve_site_filter($db, $auth, $siteId);
        $stats  = new HYS_Stats($db, $siteId, $allowedIds);
        hys_json_response(true, $stats->get_referer_distribution(
            (int)($_GET['limit'] ?? 10),
            $_GET['start'] ?? '',
            $_GET['end'] ?? ''
        ));
        break;

    case 'hys_get_hourly_pv_uv':
        $siteId = $_GET['site_id'] ?? null;
        list($siteId, $allowedIds) = hys_resolve_site_filter($db, $auth, $siteId);
        $stats  = new HYS_Stats($db, $siteId, $allowedIds);
        hys_json_response(true, $stats->get_hourly_pv_uv(
            $_GET['start'] ?? '',
            $_GET['end'] ?? ''
        ));
        break;

    case 'hys_compare_sites':
        $stats  = new HYS_Stats($db);
        $siteIdA = (int)($_GET['site_id1'] ?? 0);
        $siteIdB = (int)($_GET['site_id2'] ?? 0);
        // 非管理员只能对比自己的站点
        if (!$auth->isAdmin()) {
            $userId = $auth->getUserId();
            $siteMgr = new HYS_Site($db);
            $userSites = $siteMgr->getAll($userId);
            $userSiteIds = array_map(function($s) { return (int)$s->id; }, $userSites);
            if (!in_array($siteIdA, $userSiteIds) || !in_array($siteIdB, $userSiteIds)) {
                hys_json_response(false, [], '无权对比该站点');
                break;
            }
        }
        hys_json_response(true, $stats->compare_sites(
            $siteIdA,
            $siteIdB,
            $_GET['start'] ?? '',
            $_GET['end'] ?? ''
        ));
        break;

    case 'hys_activate_license':
        $code = $_POST['code'] ?? '';
        if ($code !== HYS_ACTIVATION_CODE) {
            hys_json_response(false, [], '激活码错误，请检查后重试。');
        }
        $hash = md5(HYS_ACTIVATION_CODE . hys_get_domain());
        $existing = $db->fetchRow("SELECT * FROM hys_settings WHERE `key` = 'activated'");
        if ($existing) {
            $db->update('hys_settings', ['value' => $hash], ['key' => 'activated']);
        } else {
            $db->insert('hys_settings', ['key' => 'activated', 'value' => $hash]);
        }
        hys_json_response(true, ['message' => '激活成功！页面即将刷新。']);
        break;

    // 站点管理
    case 'hys_create_site':
        hys_require_login();
        $userId = $auth->getUserId();
        // 未激活用户限制最多 1 个站点
        if (!hys_can_add_site($userId)) {
            hys_json_response(false, [], '免费版仅支持 1 个站点，创建更多站点需要激活系统。');
        }
        $site = new HYS_Site($db);
        $name = $_POST['name'] ?? '';
        $url  = $_POST['url'] ?? '';
        if (empty($name)) hys_json_response(false, [], '网站名称不能为空');
        $site->create($name, $url, $userId);
        hys_json_response(true, [], '创建成功');
        break;

    case 'hys_update_site':
        hys_require_login();
        $site = new HYS_Site($db);
        $id   = (int)($_POST['id'] ?? 0);
        $name = $_POST['name'] ?? '';
        $url  = $_POST['url'] ?? '';
        if (empty($name)) hys_json_response(false, [], '网站名称不能为空');
        // 非管理员只能更新自己的站点
        if (!$auth->isAdmin()) {
            $existing = $site->getById($id);
            if (!$existing || $existing->user_id != $auth->getUserId()) {
                hys_json_response(false, [], '无权操作该站点');
            }
        }
        $site->update($id, $name, $url);
        hys_json_response(true, [], '更新成功');
        break;

    case 'hys_delete_site':
        hys_require_login();
        $site   = new HYS_Site($db);
        $id     = (int)($_POST['id'] ?? 0);
        // 非管理员只能删除自己的站点
        if (!$auth->isAdmin()) {
            $existing = $site->getById($id);
            if (!$existing || $existing->user_id != $auth->getUserId()) {
                hys_json_response(false, [], '无权操作该站点');
            }
        }
        $site->delete($id);
        hys_json_response(true, [], '删除成功');
        break;

    case 'hys_regenerate_key':
        hys_require_login();
        $site = new HYS_Site($db);
        $id   = (int)($_POST['id'] ?? 0);
        // 非管理员只能操作自己的站点
        if (!$auth->isAdmin()) {
            $existing = $site->getById($id);
            if (!$existing || $existing->user_id != $auth->getUserId()) {
                hys_json_response(false, [], '无权操作该站点');
            }
        }
        $key  = $site->regenerateKey($id);
        hys_json_response(true, ['site_key' => $key], '密钥已重新生成');
        break;

    // 修改密码
    case 'hys_change_password':
        hys_require_login();
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        if (empty($old) || empty($new)) hys_json_response(false, [], '请填写所有字段');
        if (strlen($new) < 6) hys_json_response(false, [], '新密码至少6位');
        if (!$auth->changePassword($old, $new)) hys_json_response(false, [], '原密码错误');
        hys_json_response(true, [], '密码修改成功');
        break;

    // 保存头像
    case 'hys_save_avatar':
        hys_require_login();
        $url = $_POST['avatar_url'] ?? '';
        $auth->setAvatar($url);
        hys_json_response(true, [], '头像保存成功');
        break;

    // 管理员接口
    case 'hys_admin_get_users':
        if (!$auth->isAdmin()) hys_json_response(false, [], '无权限');
        hys_json_response(true, $auth->getAllUsers());
        break;

    case 'hys_admin_delete_user':
        if (!$auth->isAdmin()) hys_json_response(false, [], '无权限');
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId <= 0) hys_json_response(false, [], '无效的用户ID');
        if ($targetId === 1) hys_json_response(false, [], '不能删除管理员账号');
        // 删除用户的所有站点
        $db->query("DELETE FROM hys_stats_stats WHERE site_id IN (SELECT id FROM hys_sites WHERE user_id = ?)", [$targetId]);
        $db->query("DELETE FROM hys_stats_sessions WHERE site_id IN (SELECT id FROM hys_sites WHERE user_id = ?)", [$targetId]);
        $db->query("DELETE FROM hys_sites WHERE user_id = ?", [$targetId]);
        // 删除用户
        $db->query("DELETE FROM hys_users WHERE id = ?", [$targetId]);
        hys_json_response(true, [], '用户已删除');
        break;

    case 'hys_admin_get_user_sites':
        if (!$auth->isAdmin()) hys_json_response(false, [], '无权限');
        $userId = (int)($_GET['user_id'] ?? 0);
        $siteMgr = new HYS_Site($db);
        $sites = $siteMgr->getAll($userId);
        hys_json_response(true, $sites);
        break;

    default:
        hys_json_response(false, [], '未知操作');
}
