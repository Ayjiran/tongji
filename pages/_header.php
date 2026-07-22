<?php
/**
 * 共享布局 - 页面头部
 */
if (!isset($page_title)) $page_title = '幻隐网站统计';
if (!isset($active_nav)) $active_nav = 'dashboard';

$site_select = '';
if (isset($show_site_selector) && $show_site_selector) {
    $siteMgr = new HYS_Site($db);
    $userId = $auth->getUserId();
    $sites = $auth->isAdmin() ? $siteMgr->getAll() : $siteMgr->getAll($userId);
    $site_select = '<div class="site-select-wrap"><select id="site-select" title="切换站点">';
    $site_select .= '<option value="">全部站点</option>';
    foreach ($sites as $s) {
        $sel = (isset($site_id) && $site_id == $s->id) ? ' selected' : '';
        $site_select .= '<option value="' . $s->id . '"' . $sel . '>' . h($s->name) . '</option>';
    }
    $site_select .= '</select></div>';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo h($page_title); ?> - 幻隐网站统计</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
    <!-- 侧边栏 -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <img src="assets/icon.png" alt="幻隐统计" class="brand-logo" width="36" height="36">
            <span class="brand-text">幻隐统计</span>
            <span class="brand-ver">v1.0</span>
        </div>
        <nav class="sidebar-nav" id="sidebar-nav">
            <div class="nav-section">
                <a href="index.php?page=dashboard" class="nav-item <?php echo $active_nav === 'dashboard' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    仪表盘
                </a>
            </div>
            <div class="nav-section">
                <a href="index.php?page=sites" class="nav-item <?php echo $active_nav === 'sites' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    站点管理
                </a>

            </div>
            <div class="nav-section">
                <?php if ($auth->isAdmin()): ?>
                <a href="index.php?page=admin" class="nav-item <?php echo $active_nav === 'admin' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"/><rect x="2" y="14" width="20" height="8" rx="2" ry="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
                    管理面板
                </a>
                <?php endif; ?>
                <a href="index.php?page=settings" class="nav-item <?php echo $active_nav === 'settings' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    账号设置
                </a>
                <a href="index.php?page=about" class="nav-item <?php echo $active_nav === 'about' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    关于
                </a>
            </div>
        </nav>
        <div class="sidebar-footer">
            <?php $avatarUrl = $auth->getAvatar(); ?>
            <?php if ($avatarUrl): ?>
                <img src="<?php echo h($avatarUrl); ?>" class="user-avatar-img" width="32" height="32" alt="头像">
            <?php else: ?>
                <div class="user-avatar"><?php echo mb_substr($auth->getUsername(), 0, 1); ?></div>
            <?php endif; ?>
            <div class="user-info">
                <div class="user-name"><?php echo h($auth->getUsername()); ?></div>
                <div class="user-role"><?php echo $auth->isAdmin() ? '管理员' : '用户'; ?></div>
            </div>
            <a href="index.php?page=logout" class="logout-btn" title="退出">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
        </div>
    </aside>

    <!-- 主内容 -->
    <main class="main-content">
        <div class="topbar">
            <button id="mobile-menu-btn" style="display:none;background:none;border:none;color:var(--text-primary);padding:4px;cursor:pointer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <h2 class="topbar-title"><?php echo h($page_title); ?></h2>
            <div class="topbar-actions">
                <button id="theme-toggle" class="theme-toggle" title="切换主题" onclick="HYS.toggleTheme()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                    主题
                </button>
                <?php echo $site_select; ?>
            </div>
        </div>
        <div class="page-content">
