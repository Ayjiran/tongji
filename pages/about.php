<?php
$page_title = '关于';
$active_nav  = 'about';

include HYS_ROOT . '/pages/_header.php';
?>

<div class="section-header">
    <h2>关于幻隐统计</h2>
    <span class="tag tag-accent">v1.0</span>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div class="sc-icon sc-icon-indigo" style="width:40px;height:40px;display:flex;align-items:center;justify-content:center;border-radius:10px;margin-bottom:0">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
            </div>
        </div>
        <p style="font-size:14px;line-height:1.8;color:var(--text-secondary)">
            幻隐网站统计是一款独立的网站访问分析平台，专为中小型网站设计。无需依赖第三方服务，数据完全私有化部署，提供从流量概览到访客画像的全方位分析能力。
        </p>
    </div>

    <div class="card">
        <div class="card-header"><h3>开发者</h3></div>
        <table style="font-size:13px;width:100%">
            <tr><td style="color:var(--text-muted);padding:8px 12px 8px 0;white-space:nowrap">公司</td><td>长春幻隐网络科技有限公司</td></tr>
            <tr><td style="color:var(--text-muted);padding:8px 12px 8px 0;white-space:nowrap">网站</td><td><a href="https://www.ayjrw.cn" target="_blank" rel="noopener" style="color:var(--accent)">https://www.ayjrw.cn</a></td></tr>
            <tr><td style="color:var(--text-muted);padding:8px 12px 8px 0;white-space:nowrap">语言</td><td>PHP 7.4+ / MySQL 5.7+</td></tr>
            <tr><td style="color:var(--text-muted);padding:8px 12px 8px 0;white-space:nowrap">前端</td><td>原生 HTML / CSS / JS + Chart.js</td></tr>
            <tr><td style="color:var(--text-muted);padding:8px 12px 8px 0;white-space:nowrap">激活</td><td><?php echo hys_is_activated() ? '<span class="tag tag-success">已激活</span>' : '<span class="tag tag-danger">未激活</span>'; ?></td></tr>
        </table>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header"><h3>功能特性</h3></div>
    <div class="grid-3" style="gap:12px">
        <div class="stat-card" style="cursor:default"><div class="sc-icon sc-icon-indigo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div><div class="sc-label">PV / UV / IP 统计</div><div class="text-sm text-muted mt-1">实时趋势图表</div></div>
        <div class="stat-card" style="cursor:default"><div class="sc-icon sc-icon-amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10"/></svg></div><div class="sc-label">浏览器/OS/设备</div><div class="text-sm text-muted mt-1">多维分布分析</div></div>
        <div class="stat-card" style="cursor:default"><div class="sc-icon sc-icon-emerald"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div><div class="sc-label">访客来源追踪</div><div class="text-sm text-muted mt-1">搜索引擎关键词</div></div>
        <div class="stat-card" style="cursor:default"><div class="sc-icon sc-icon-blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="1" width="22" height="22" rx="2"/><line x1="1" y1="8" x2="23" y2="8"/><line x1="8" y1="1" x2="8" y2="23"/></svg></div><div class="sc-label">IP 地域分布</div><div class="text-sm text-muted mt-1">可视化地图</div></div>
        <div class="stat-card" style="cursor:default"><div class="sc-icon sc-icon-rose"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"/><rect x="2" y="14" width="20" height="8" rx="2" ry="2"/></svg></div><div class="sc-label">Bot 识别过滤</div><div class="text-sm text-muted mt-1">爬虫智能过滤</div></div>
       </div>
    </div>
</div>

<?php include HYS_ROOT . '/pages/_footer.php'; ?>
