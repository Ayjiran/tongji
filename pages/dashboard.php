<?php
$page_title = '仪表盘';
$active_nav  = 'dashboard';
$show_site_selector = true;
$activated = hys_is_activated();
$site_id = isset($site_id) ? (int)$site_id : 0;

// 站点数据隔离：非管理员只看到自己站点的数据
if ($auth->isAdmin()) {
    $allowedSiteIds = null;
} else {
    $userId = $auth->getUserId();
    $siteMgr = new HYS_Site($db);
    $userSites = $siteMgr->getAll($userId);
    $allowedSiteIds = [];
    foreach ($userSites as $s) $allowedSiteIds[] = (int)$s->id;
}

// 查询站点总数，管理员和非管理员均适用
$siteCount = 0;
if ($auth->isAdmin()) {
    $siteCount = (int)$db->fetchVar("SELECT COUNT(*) as cnt FROM hys_sites");
} else {
    $siteCount = count($allowedSiteIds);
}
$hasNoSites = ($siteCount === 0);

if (!$hasNoSites) {
    $stats = new HYS_Stats($db, $site_id ?: null, $allowedSiteIds);
    $today = $stats->get_today_overview();
}

include HYS_ROOT . '/pages/_header.php';
?>

<?php if ($hasNoSites): ?>
<div class="card empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="12" width="3" height="8" rx="1"/>
        <rect x="8.5" y="7" width="3" height="13" rx="1"/>
        <rect x="14" y="3" width="3" height="17" rx="1"/>
        <rect x="19.5" y="10" width="3" height="10" rx="1"/>
    </svg>
    <h3>暂无站点</h3>
    <p>请先创建一个站点，开始统计您的网站数据</p>
    <a href="index.php?page=sites" class="btn btn-primary">创建站点</a>
</div>
<?php else: ?>

<!-- Overview Cards -->
<div class="stats-row">
    <div class="stat-card">
        <div class="sc-icon sc-icon-indigo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div>
        <div class="sc-label">今日 PV</div>
        <div class="sc-value" id="val-today-pv"><?php echo number_format($today['today_pv']); ?></div>
    </div>
    <div class="stat-card">
        <div class="sc-icon sc-icon-amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
        <div class="sc-label">今日 UV</div>
        <div class="sc-value" id="val-today-uv"><?php echo number_format($today['today_uv']); ?></div>
    </div>
    <div class="stat-card">
        <div class="sc-icon sc-icon-emerald"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"/><rect x="2" y="14" width="20" height="8" rx="2" ry="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg></div>
        <div class="sc-label">今日 IP</div>
        <div class="sc-value" id="val-today-ip"><?php echo number_format($today['today_ip']); ?></div>
    </div>
    <div class="stat-card">
        <div class="sc-icon sc-icon-blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg></div>
        <div class="sc-label">当前在线</div>
        <div class="sc-value" id="val-online"><?php echo number_format($today['online']); ?></div>
        <div class="sc-sub">5 分钟内活跃</div>
    </div>
    <?php if ($activated): ?>
    <div class="stat-card">
        <div class="sc-icon sc-icon-violet"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20z"/><path d="M12 6v6l4 2"/></svg></div>
        <div class="sc-label">跳出率 / 新访客</div>
        <div class="sc-value" id="val-bounce"><?php echo $today['bounce_rate']; ?>%</div>
        <div class="sc-sub" id="val-new">新访客 <?php echo $today['new_visitors']; ?></div>
    </div>
    <div class="stat-card">
        <div class="sc-icon sc-icon-rose"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M7.5 13.5A5.5 5.5 0 0 1 12 8c1.5 0 2.8.6 3.8 1.5"/></svg></div>
        <div class="sc-label">Bot / 爬虫</div>
        <div class="sc-value" id="val-bots"><?php echo number_format($today['bots']); ?></div>
    </div>
    <?php endif; ?>
</div>

<!-- Trend Chart -->
<div class="card">
    <div class="card-header">
        <h3>访问量趋势</h3>
        <div class="date-range">
            <input type="date" id="date-start">
            <span>至</span>
            <input type="date" id="date-end">
            <button class="btn btn-sm btn-primary" onclick="loadDashboard()" style="margin-left:8px">查询</button>
        </div>
    </div>
    <div class="chart-wrap"><canvas id="chart-daily"></canvas></div>
</div>

<?php if ($activated): ?>
<!-- Top Sites + Referer TOP10 -->
<div class="grid-2" id="section-summary">
    <!-- Top Sites -->
    <div class="card" id="card-top-sites">
        <div class="card-header"><h3>Top 站点排行</h3></div>
        <div class="table-wrap" id="wrap-top-sites">
            <table>
                <thead><tr><th>#</th><th>站点</th><th>今日 PV</th><th>今日 UV</th><th>总 PV</th></tr></thead>
                <tbody id="tb-top-sites"></tbody>
            </table>
        </div>
    </div>
    <!-- Referer TOP10 -->
    <div class="card">
        <div class="card-header"><h3>来源 TOP 10</h3></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>来源</th><th>次数</th></tr></thead>
                <tbody id="tb-top-referers"></tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h3>浏览器分布</h3></div>
        <div class="chart-wrap chart-wrap-sm"><canvas id="chart-browser"></canvas></div>
    </div>
    <div class="card">
        <div class="card-header"><h3>操作系统分布</h3></div>
        <div class="chart-wrap chart-wrap-sm"><canvas id="chart-os"></canvas></div>
    </div>
    <div class="card">
        <div class="card-header"><h3>设备类型</h3></div>
        <div class="chart-wrap chart-wrap-sm"><canvas id="chart-device"></canvas></div>
    </div>
    <div class="card">
        <div class="card-header"><h3>时段分布</h3></div>
        <div class="chart-wrap chart-wrap-sm"><canvas id="chart-hourly"></canvas></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>来访页面 TOP 15</h3></div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>页面路径</th><th>访问次数</th></tr></thead>
        <tbody id="tb-top-pages"></tbody>
    </table></div>
</div>
<?php else: ?>
<div class="card empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2" width="48" height="48"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    <h3>系统未激活</h3>
    <p>请先激活系统以解锁完整统计功能</p>
    <a href="index.php?page=activate" class="btn btn-primary">前往激活</a>
</div>
<?php endif; ?>

<!-- Recent -->
<div class="card">
    <div class="card-header">
        <h3>最近访问</h3>
        <a href="javascript:void(0)" onclick="loadRecentVisits(1)" style="font-size:12px;color:var(--primary)">刷新</a>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>时间</th><th>IP</th><th>地区</th><th>浏览器</th><th>系统</th><th>设备</th><th>页面</th></tr></thead>
        <tbody id="tb-recent"></tbody>
    </table></div>
    <div id="recent-pagination" style="display:flex;justify-content:center;align-items:center;gap:12px;padding:12px 16px;border-top:1px solid var(--border-color)"></div>
</div>

<?php if ($activated): ?>
<!-- Region Stats Top10 -->
<div class="card" id="card-region-stats">
    <div class="card-header"><h3>地区访问统计 Top10</h3></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>地区</th><th>访问次数</th></tr></thead>
            <tbody id="tb-region-stats"></tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
window.loadDashboard = async function() {
    var start = document.getElementById('date-start').value;
    var end   = document.getElementById('date-end').value;
    var sid   = HYS.state.siteId || '';

    var data = await HYS.apiGet('hys_get_dashboard', { site_id: sid, start: start, end: end });
    if (!data.success) return;
    var d = data.data;

    // Update today overview cards
    if (d.today) {
        document.getElementById('val-today-pv').textContent = HYS.formatNumber(d.today.today_pv || 0);
        document.getElementById('val-today-uv').textContent = HYS.formatNumber(d.today.today_uv || 0);
        document.getElementById('val-today-ip').textContent = HYS.formatNumber(d.today.today_ip || 0);
        document.getElementById('val-online').textContent = HYS.formatNumber(d.today.online || 0);
        document.getElementById('val-bounce').textContent = (d.today.bounce_rate || 0) + '%';
        document.getElementById('val-bots').textContent = HYS.formatNumber(d.today.bots || 0);
    }

    // Daily trend
    HYS.renderLineChart('chart-daily',
        d.daily.map(function(x) { return x.visit_date; }),
        [
            { label: 'PV', data: d.daily.map(function(x) { return x.pv; }), borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.08)', fill: true, tension: .3, borderWidth: 2, pointRadius: 1 },
            { label: 'UV', data: d.daily.map(function(x) { return x.uv; }), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.08)', fill: true, tension: .3, borderWidth: 2, pointRadius: 1 },
            { label: 'IP', data: d.daily.map(function(x) { return x.ip_count; }), borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.08)', fill: true, tension: .3, borderWidth: 2, pointRadius: 1 }
        ]
    );

    if (d.activated) {
        HYS.renderDoughnut('chart-browser', d.browsers.map(function(x){return x.browser;}), d.browsers.map(function(x){return x.count;}));
        HYS.renderDoughnut('chart-os', d.os.map(function(x){return x.os;}), d.os.map(function(x){return x.count;}));
        HYS.renderDoughnut('chart-device', d.devices.map(function(x){return x.device;}), d.devices.map(function(x){return x.count;}));
        HYS.renderBar('chart-hourly', d.hourly.map(function(x){return x.hour+':00';}), d.hourly.map(function(x){return x.count;}));

        // Top pages
        var tp = '';
        (d.top_pages || []).forEach(function(x, i) {
            tp += '<tr><td>' + (i+1) + '</td><td>' + (x.request_uri || '/') + '</td><td>' + HYS.formatNumber(x.count) + '</td></tr>';
        });
        document.getElementById('tb-top-pages').innerHTML = tp || '<tr><td colspan="3" class="text-center text-muted">暂无数据</td></tr>';
    }

    // Recent visits (paginated)
    loadRecentVisits(1);

    // Top sites summary
    HYS.apiGet('hys_get_sites_summary', {}).then(function(r) {
        if (!r.success || !r.data.length) return;
        var ts = '';
        r.data.forEach(function(x, i) {
            if (i >= 10) return;
            ts += '<tr><td>' + (i+1) + '</td><td><a href="index.php?page=site-stats&id=' + x.id + '">' + x.name + '</a></td><td>' + HYS.formatNumber(x.today_pv) + '</td><td>' + HYS.formatNumber(x.today_uv) + '</td><td>' + HYS.formatNumber(x.total_pv) + '</td></tr>';
        });
        document.getElementById('tb-top-sites').innerHTML = ts || '<tr><td colspan="5" class="text-center text-muted">暂无数据</td></tr>';
    });

    // Region Stats Top10
    HYS.apiGet('hys_get_region_stats', { site_id: sid, start: start, end: end }).then(function(r) {
        if (!r.success) return;
        var trs = '';
        (r.data || []).forEach(function(x, i) {
            trs += '<tr><td>' + (i+1) + '</td><td>' + (x.region || '未知') + '</td><td>' + HYS.formatNumber(x.count) + '</td></tr>';
        });
        document.getElementById('tb-region-stats').innerHTML = trs || '<tr><td colspan="3" class="text-center text-muted">暂无地区数据</td></tr>';
    });

    // Top referers
    HYS.apiGet('hys_get_referers', { site_id: sid, start: start, end: end, limit: 10 }).then(function(r) {
        if (!r.success) return;
        var trf = '';
        (r.data || []).forEach(function(x, i) {
            var host;
            try { host = new URL(x.referer).hostname; } catch(e) { host = x.referer || '(直接访问)'; }
            trf += '<tr><td>' + (i+1) + '</td><td title="'+x.referer+'">' + host + '</td><td>' + HYS.formatNumber(x.count) + '</td></tr>';
        });
        document.getElementById('tb-top-referers').innerHTML = trf || '<tr><td colspan="3" class="text-center text-muted">暂无数据</td></tr>';
    });
};

window.loadRecentVisits = async function(page) {
    var start = document.getElementById('date-start').value;
    var end   = document.getElementById('date-end').value;
    var sid   = HYS.state.siteId || '';
    var data  = await HYS.apiGet('hys_get_recent_visits', { site_id: sid, start: start, end: end, page: page });
    if (!data.success) return;
    var d = data.data;

    // Render table
    var tr = '';
    (d.data || []).forEach(function(x) {
        tr += '<tr><td>' + x.visit_time + '</td><td>' + x.ip + '</td><td>' + (x.region || '-') + '</td><td>' + x.browser + '</td><td>' + x.os + '</td><td>' + x.device + '</td><td title="'+x.request_uri+'">' + (x.request_uri||'/').substring(0,40) + '</td></tr>';
    });
    document.getElementById('tb-recent').innerHTML = tr || '<tr><td colspan="7" class="text-center text-muted">暂无数据</td></tr>';

    // Render pagination
    var pg = '';
    if (d.total_pages > 1) {
        pg += '<span style="font-size:13px;color:var(--text-muted)">共 ' + d.total + ' 条，第 ' + d.page + '/' + d.total_pages + ' 页</span>';
        if (d.page > 1) pg += '<button class="btn btn-sm" onclick="loadRecentVisits('+(d.page-1)+')" style="padding:4px 12px">上一页</button>';
        if (d.page < d.total_pages) pg += '<button class="btn btn-sm" onclick="loadRecentVisits('+(d.page+1)+')" style="padding:4px 12px">下一页</button>';
    }
    document.getElementById('recent-pagination').innerHTML = pg;
};

document.addEventListener('DOMContentLoaded', function() {
    var dr = HYS.getDefaultDateRange();
    document.getElementById('date-start').value = dr.start;
    document.getElementById('date-end').value = dr.end;
    loadDashboard();
});
</script>

<?php endif; ?>

<?php include HYS_ROOT . '/pages/_footer.php'; ?>
