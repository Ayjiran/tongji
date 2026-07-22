<?php
$page_title = '数据对比';
$active_nav  = 'compare';
$activated = hys_is_activated();

// Load all sites for the dropdown
$siteMgr = new HYS_Site($db);
$userId = $auth->getUserId();
$sites = $activated ? ($auth->isAdmin() ? $siteMgr->getAll() : $siteMgr->getAll($userId)) : [];

include HYS_ROOT . '/pages/_header.php';
?>

<?php if (!$activated): ?>
<div class="card empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2" width="48" height="48"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    <p>请先激活系统以使用数据对比功能</p>
    <a href="index.php?page=activate" class="btn btn-primary">前往激活</a>
</div>
<?php else: ?>

<div class="card">
    <div class="card-header"><h3>站点对比</h3></div>
    <div class="form-row" style="margin-bottom:20px">
        <div class="form-col">
            <label>站点 A</label>
            <select id="site-a">
                <option value="">-- 选择站点 --</option>
                <?php foreach ($sites as $s): ?>
                <option value="<?php echo $s->id; ?>"><?php echo h($s->name); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-col">
            <label>站点 B</label>
            <select id="site-b">
                <option value="">-- 选择站点 --</option>
                <?php foreach ($sites as $s): ?>
                <option value="<?php echo $s->id; ?>"><?php echo h($s->name); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-col" style="display:flex;align-items:flex-end">
            <button class="btn btn-primary" onclick="compareSites()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                对比
            </button>
        </div>
    </div>
    <div id="compare-result">
        <p class="text-center text-muted" style="padding:40px 0">选择两个站点并点击对比</p>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header"><h3>时间段对比</h3></div>
    <div class="form-row" style="margin-bottom:20px">
        <div class="form-col">
            <label>站点</label>
            <select id="cp-site" style="width:100%">
                <option value="">全部站点</option>
                <?php foreach ($sites as $s): ?>
                <option value="<?php echo $s->id; ?>"><?php echo h($s->name); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-row" style="margin-bottom:20px">
        <div class="form-col">
            <label>时间段 1</label>
            <div class="date-range" style="flex-wrap:wrap">
                <input type="date" id="cp-start1"><span>至</span><input type="date" id="cp-end1">
            </div>
        </div>
        <div class="form-col">
            <label>时间段 2</label>
            <div class="date-range" style="flex-wrap:wrap">
                <input type="date" id="cp-start2"><span>至</span><input type="date" id="cp-end2">
            </div>
        </div>
        <div class="form-col" style="display:flex;align-items:flex-end">
            <button class="btn btn-primary" onclick="compareTime()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                对比
            </button>
        </div>
    </div>
    <div id="compare-time-result">
        <p class="text-center text-muted" style="padding:40px 0">选择时间段并点击对比</p>
    </div>
</div>

<?php endif; ?>

<script>
function formatDate(d) { return d.toISOString().split('T')[0]; }

function initCompareDates() {
    var now = new Date();
    document.getElementById('cp-start1').value = formatDate(new Date(now.getFullYear(), now.getMonth(), now.getDate()-30));
    document.getElementById('cp-end1').value = formatDate(now);
    document.getElementById('cp-start2').value = formatDate(new Date(now.getFullYear(), now.getMonth()-1, now.getDate()-30));
    document.getElementById('cp-end2').value = formatDate(new Date(now.getFullYear(), now.getMonth()-1, now.getDate()));
}

async function compareSites() {
    var a = document.getElementById('site-a').value;
    var b = document.getElementById('site-b').value;
    if (!a || !b) { HYS.toast('请选择两个站点', 'error'); return; }
    var data = await HYS.apiGet('hys_compare_sites', { site_id1: a, site_id2: b });
    if (!data.success) return;
    var d = data.data;
    document.getElementById('compare-result').innerHTML = renderCompareTable(d.site_a, d.site_b, d.site_a_label, d.site_b_label, '站点');
}

async function compareTime() {
    var s1 = document.getElementById('cp-start1').value;
    var e1 = document.getElementById('cp-end1').value;
    var s2 = document.getElementById('cp-start2').value;
    var e2 = document.getElementById('cp-end2').value;
    var sid = document.getElementById('cp-site').value;
    if (!s1||!e1||!s2||!e2) { HYS.toast('请填写完整的日期范围','error'); return; }
    var data = await HYS.apiGet('hys_get_compare', { site_id: sid, start1:s1, end1:e1, start2:s2, end2:e2 });
    if (!data.success) return;
    var d = data.data;
    var p1 = d.period1, p2 = d.period2;
    var html = '<div class="stats-row">' +
        '<div class="stat-card"><div class="sc-icon sc-icon-indigo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div><div class="sc-label">PV (' + d.period1_label + ')</div><div class="sc-value">' + HYS.formatNumber(p1.total_pv) + '</div></div>' +
        '<div class="stat-card"><div class="sc-icon sc-icon-amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div><div class="sc-label">UV (' + d.period1_label + ')</div><div class="sc-value">' + HYS.formatNumber(p1.total_uv) + '</div></div>' +
        '<div class="stat-card"><div class="sc-icon sc-icon-emerald"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"/><rect x="2" y="14" width="20" height="8" rx="2" ry="2"/></svg></div><div class="sc-label">IP (' + d.period1_label + ')</div><div class="sc-value">' + HYS.formatNumber(p1.total_ip) + '</div></div>' +
        '<div class="stat-card"><div class="sc-icon sc-icon-blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg></div><div class="sc-label">PV (' + d.period2_label + ')</div><div class="sc-value">' + HYS.formatNumber(p2.total_pv) + '</div></div>' +
    '</div>';
    html += renderCompareTable(p1, p2, d.period1_label, d.period2_label, '时间段');
    document.getElementById('compare-time-result').innerHTML = html;
}

function renderCompareTable(a, b, labelA, labelB, type) {
    var rows = '';
    var metrics = [
        { key: 'total_pv', name: 'PV' },
        { key: 'total_uv', name: 'UV' },
        { key: 'total_ip', name: 'IP' },
        { key: 'avg_duration', name: '平均停留(秒)' },
        { key: 'total_visits', name: '独立会话' }
    ];
    metrics.forEach(function(m) {
        var va = a[m.key] || 0, vb = b[m.key] || 0;
        var diff = va - vb;
        var cls = diff > 0 ? 'text-success' : (diff < 0 ? 'text-danger' : '');
        rows += '<tr><td class="fw-600">' + m.name + '</td><td>' + HYS.formatNumber(va) + '</td><td>' + HYS.formatNumber(vb) + '</td><td class="' + cls + '">' + (diff >= 0 ? '+' : '') + HYS.formatNumber(diff) + '</td></tr>';
    });
    return '<div class="table-wrap mt-4"><table><thead><tr><th>指标</th><th>' + labelA + '</th><th>' + labelB + '</th><th>差值</th></tr></thead><tbody>' + rows + '</tbody></table></div>';
}

document.addEventListener('DOMContentLoaded', initCompareDates);
</script>

<?php include HYS_ROOT . '/pages/_footer.php'; ?>
