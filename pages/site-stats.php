<?php
$page_title = '站点详情';
$active_nav  = 'sites';
$activated = hys_is_activated();

$site = null;
$site_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($site_id > 0) {
    $siteMgr = new HYS_Site($db);
    $site = $siteMgr->getById($site_id);
    // 非管理员只能查看自己的站点
    if ($site && !$auth->isAdmin() && $site->user_id != $auth->getUserId()) {
        $site = null;
        $site_id = 0;
    }
    if (!$site) $site_id = 0;
}

include HYS_ROOT . '/pages/_header.php';
?>

<?php if (!$activated): ?>
<div class="card empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2" width="48" height="48"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    <p>请先激活系统以查看站点详情</p>
    <a href="index.php?page=activate" class="btn btn-primary">前往激活</a>
</div>
<?php elseif (!$site): ?>
<div class="card empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2" width="48" height="48"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <p>站点不存在或已被删除</p>
    <a href="index.php?page=sites" class="btn btn-primary">返回站点列表</a>
</div>
<?php else:
    $stats = new HYS_Stats($db, $site_id);
    $today = $stats->get_today_overview();
    $total = $stats->get_overview();
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <a href="index.php?page=sites">站点管理</a>
    <span class="sep">/</span>
    <span><?php echo h($site->name); ?></span>
</div>

<!-- Overview Cards -->
<div class="stats-row" id="overview-cards">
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
        <div class="sc-sub">5分钟内活跃</div>
    </div>
    <div class="stat-card">
        <div class="sc-icon sc-icon-violet"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
        <div class="sc-label">总 PV</div>
        <div class="sc-value" id="val-total-pv"><?php echo number_format($total['total_pv']); ?></div>
    </div>
    <div class="stat-card">
        <div class="sc-icon sc-icon-rose"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
        <div class="sc-label">总 UV / IP</div>
        <div class="sc-value" id="val-total-uv"><?php echo number_format($total['total_uv']); ?> / <?php echo number_format($total['total_ip']); ?></div>
    </div>
</div>

<!-- Date Filter -->
<div class="card">
    <div class="card-header">
        <h3>数据范围筛选</h3>
        <div class="date-range">
            <input type="date" id="date-start">
            <span>至</span>
            <input type="date" id="date-end">
            <button class="btn btn-sm btn-primary" onclick="loadSiteStats()" style="margin-left:8px">查询</button>
        </div>
    </div>
</div>

<!-- Hourly PV/UV Line Chart -->
<div class="card">
    <div class="card-header"><h3>今日访问趋势（按小时）</h3></div>
    <div class="chart-wrap"><canvas id="chart-hourly"></canvas></div>
</div>

<div class="grid-2">
    <!-- Referer Distribution -->
    <div class="card">
        <div class="card-header"><h3>来源分布</h3></div>
        <div class="chart-wrap chart-wrap-sm"><canvas id="chart-referer"></canvas></div>
    </div>
    <!-- Device Distribution -->
    <div class="card">
        <div class="card-header"><h3>设备类型</h3></div>
        <div class="chart-wrap chart-wrap-sm"><canvas id="chart-device"></canvas></div>
    </div>
</div>

<div class="grid-2">
    <!-- Browser -->
    <div class="card">
        <div class="card-header"><h3>浏览器分布</h3></div>
        <div class="chart-wrap chart-wrap-sm"><canvas id="chart-browser"></canvas></div>
    </div>
    <!-- OS -->
    <div class="card">
        <div class="card-header"><h3>操作系统分布</h3></div>
        <div class="chart-wrap chart-wrap-sm"><canvas id="chart-os"></canvas></div>
    </div>
</div>

<!-- Top Pages -->
<div class="card">
    <div class="card-header"><h3>来访页面 TOP 15</h3></div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>页面路径</th><th>访问次数</th></tr></thead>
        <tbody id="tb-top-pages"></tbody>
    </table></div>
</div>

<!-- Geo Distribution -->
<div class="card">
    <div class="card-header"><h3>地域分布</h3></div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>国家</th><th>地区</th><th>城市</th><th>访问次数</th></tr></thead>
        <tbody id="tb-geo"></tbody>
    </table></div>
</div>

<!-- Region Stats Top10 -->
<div class="card">
    <div class="card-header"><h3>地区访问统计 Top10</h3></div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>地区</th><th>访问次数</th></tr></thead>
        <tbody id="tb-region-stats"></tbody>
    </table></div>
</div>

<!-- Recent Visits -->
<div class="card">
    <div class="card-header">
        <h3>最近访问记录</h3>
        <a href="javascript:void(0)" onclick="loadRecentVisits(1)" style="font-size:12px;color:var(--primary)">刷新</a>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>时间</th><th>IP</th><th>地区</th><th>来源</th><th>浏览器</th><th>OS</th><th>设备</th><th>页面</th></tr></thead>
        <tbody id="tb-recent"></tbody>
    </table></div>
    <div id="recent-pagination" style="display:flex;justify-content:center;align-items:center;gap:12px;padding:12px 16px;border-top:1px solid var(--border-color)"></div>
</div>

<script>
var SITE_ID = <?php echo $site_id; ?>;

function initDates() {
    var dr = HYS.getDefaultDateRange ? HYS.getDefaultDateRange() : (function(){
        var e = new Date(), s = new Date(); s.setDate(e.getDate()-30);
        return {start: s.toISOString().split('T')[0], end: e.toISOString().split('T')[0]};
    })();
    document.getElementById('date-start').value = dr.start;
    document.getElementById('date-end').value = dr.end;
}

window.loadSiteStats = async function() {
    var start = document.getElementById('date-start').value;
    var end   = document.getElementById('date-end').value;
    var data = await HYS.apiGet('hys_get_dashboard', { site_id: SITE_ID, start: start, end: end });
    if (!data.success) return;

    var d = data.data;

    // Update overview cards
    if (d.overview) {
        document.getElementById('val-total-pv').textContent = HYS.formatNumber(d.overview.total_pv);
        document.getElementById('val-total-uv').textContent = HYS.formatNumber(d.overview.total_uv) + ' / ' + HYS.formatNumber(d.overview.total_ip);
    }

    // Hourly PV/UV
    if (d.hourly && d.hourly.length) {
        HYS.renderLineChart('chart-hourly',
            d.hourly.map(function(x) { return x.hour + ':00'; }),
            [
                { label: 'PV', data: d.hourly.map(function(x) { return x.count; }), borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.08)', fill: true, tension: .3, borderWidth: 2, pointRadius: 2, pointHoverRadius: 5 }
            ]
        );
    }

    // Referers
    if (d.activated) {
        HYS.apiGet('hys_get_referers', { site_id: SITE_ID, start: start, end: end, limit: 10 }).then(function(r) {
            if (r.success && r.data.length) {
                HYS.renderDoughnut('chart-referer',
                    r.data.map(function(x) {
                        try { return new URL(x.referer).hostname; } catch(e) { return x.referer.substring(0, 30); }
                    }),
                    r.data.map(function(x) { return x.count; })
                );
            }
        });

        if (d.devices) HYS.renderDoughnut('chart-device', d.devices.map(function(x){return x.device;}), d.devices.map(function(x){return x.count;}));
        if (d.browsers) HYS.renderDoughnut('chart-browser', d.browsers.map(function(x){return x.browser;}), d.browsers.map(function(x){return x.count;}));
        if (d.os) HYS.renderDoughnut('chart-os', d.os.map(function(x){return x.os;}), d.os.map(function(x){return x.count;}));

        // Top pages
        var tp = '';
        (d.top_pages || []).forEach(function(x, i) {
            tp += '<tr><td>' + (i+1) + '</td><td>' + (x.request_uri || '/') + '</td><td>' + HYS.formatNumber(x.count) + '</td></tr>';
        });
        document.getElementById('tb-top-pages').innerHTML = tp || '<tr><td colspan="3" class="text-center text-muted">暂无数据</td></tr>';

        // Geo
        var tg = '';
        (d.geo || []).forEach(function(x, i) {
            tg += '<tr><td>' + (i+1) + '</td><td>' + (x.country || '-') + '</td><td>' + (x.region || '-') + '</td><td>' + (x.city || '-') + '</td><td>' + HYS.formatNumber(x.count) + '</td></tr>';
        });
        document.getElementById('tb-geo').innerHTML = tg || '<tr><td colspan="5" class="text-center text-muted">暂无地域数据</td></tr>';
    }

    // Recent (paginated)
    loadRecentVisits(1);

    // Region Stats Top10
    HYS.apiGet('hys_get_region_stats', { site_id: SITE_ID, start: start, end: end }).then(function(r) {
        if (!r.success) return;
        var trs = '';
        (r.data || []).forEach(function(x, i) {
            trs += '<tr><td>' + (i+1) + '</td><td>' + (x.region || '未知') + '</td><td>' + HYS.formatNumber(x.count) + '</td></tr>';
        });
        document.getElementById('tb-region-stats').innerHTML = trs || '<tr><td colspan="3" class="text-center text-muted">暂无地区数据</td></tr>';
    });
};

window.loadRecentVisits = async function(page) {
    var start = document.getElementById('date-start').value;
    var end   = document.getElementById('date-end').value;
    var data  = await HYS.apiGet('hys_get_recent_visits', { site_id: SITE_ID, start: start, end: end, page: page });
    if (!data.success) return;
    var d = data.data;

    // Render table
    var tr = '';
    (d.data || []).forEach(function(x) {
        tr += '<tr><td>' + x.visit_time + '</td><td>' + x.ip + '</td><td>' + (x.region || '-') + '</td><td title="' + (x.referer||'') + '">' + (x.referer ? x.referer.substring(0,25) : '-') + '</td><td>' + x.browser + '</td><td>' + x.os + '</td><td>' + x.device + '</td><td title="'+x.request_uri+'">' + (x.request_uri||'/').substring(0,40) + '</td></tr>';
    });
    document.getElementById('tb-recent').innerHTML = tr || '<tr><td colspan="8" class="text-center text-muted">暂无数据</td></tr>';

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
    initDates();
    loadSiteStats();
});
</script>

<?php endif; ?>
<?php include HYS_ROOT . '/pages/_footer.php'; ?>
