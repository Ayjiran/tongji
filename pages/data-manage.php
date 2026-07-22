<?php
$page_title = '数据管理';
$active_nav  = 'data-manage';
$show_site_selector = false;
$activated = hys_is_activated();

include HYS_ROOT . '/pages/_header.php';
?>

<?php if (!$activated): ?>
<div class="card empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2" width="48" height="48"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    <p>请先激活系统以使用数据管理功能</p>
    <a href="index.php?page=activate" class="btn btn-primary">前往激活</a>
</div>
<?php else: ?>
<div class="data-manage-grid">
    <!-- 数据清理 -->
    <div class="card card-danger">
        <div class="card-header">
            <h3>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18" style="vertical-align:-3px;margin-right:6px"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                清理数据
            </h3>
            <span class="tag tag-danger">高危操作</span>
        </div>
        <p class="text-muted text-sm mb-4">删除指定日期范围内的统计数据。此操作不可撤销，建议先导出备份。</p>
        <div class="date-input-group">
            <div><label>开始日期</label><input type="date" id="clean-start"></div>
            <div><label>结束日期</label><input type="date" id="clean-end"></div>
        </div>
        <div class="preview-box" id="clean-preview"></div>
        <div style="display:flex;gap:8px">
            <button class="btn btn-secondary" onclick="previewClean()">预览范围</button>
            <button class="btn btn-danger" onclick="cleanData()">清理数据</button>
        </div>
    </div>

    <!-- 数据导出 -->
    <div class="card">
        <div class="card-header">
            <h3>
                <svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" width="18" height="18" style="vertical-align:-3px;margin-right:6px"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                导出数据
            </h3>
        </div>
        <p class="text-muted text-sm mb-4">将统计数据导出为 CSV 文件，可直接在 Excel 中打开分析。</p>
        <div class="date-input-group">
            <div><label>开始日期</label><input type="date" id="export-start"></div>
            <div><label>结束日期</label><input type="date" id="export-end"></div>
        </div>
        <button class="btn btn-primary" onclick="exportData()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            导出 CSV
        </button>
    </div>
</div>
<?php endif; ?>

<script>
function formatDate(d) { return d.toISOString().split('T')[0]; }

document.addEventListener('DOMContentLoaded', function() {
    var today = new Date();
    var weekAgo = new Date(); weekAgo.setDate(today.getDate()-7);
    ['clean-start','export-start'].forEach(function(id) {
        var el = document.getElementById(id); if (el) el.value = formatDate(weekAgo);
    });
    ['clean-end','export-end'].forEach(function(id) {
        var el = document.getElementById(id); if (el) el.value = formatDate(today);
    });
});

async function previewClean() {
    var start = document.getElementById('clean-start').value;
    var end = document.getElementById('clean-end').value;
    if (!start||!end) { HYS.toast('请选择日期范围','error'); return; }
    var data = await HYS.apiGet('hys_get_dashboard', { start: start, end: end });
    if (!data.success) return;
    var o = data.data.overview || {};
    var el = document.getElementById('clean-preview');
    el.style.display = 'block';
    el.innerHTML = '该范围内共 <b>' + HYS.formatNumber(o.total_pv||0) + '</b> 条 PV，<b>' + HYS.formatNumber(o.total_uv||0) + '</b> 个 UV，<b>' + HYS.formatNumber(o.total_ip||0) + '</b> 个 IP。';
}

async function cleanData() {
    var start = document.getElementById('clean-start').value;
    var end = document.getElementById('clean-end').value;
    if (!start||!end) { HYS.toast('请选择日期范围','error'); return; }
    if (!confirm('确定要删除 ' + start + ' 至 ' + end + ' 的全部数据吗？此操作不可撤销！\n建议先导出备份。')) return;
    if (!confirm('再次确认：删除后数据无法恢复。确定吗？')) return;
    var res = await HYS.apiPost('hys_clean_data', { start: start, end: end });
    HYS.toast(res.message || '已清理统计数据', 'success');
    document.getElementById('clean-preview').style.display = 'none';
}

function exportData() {
    var start = document.getElementById('export-start').value;
    var end = document.getElementById('export-end').value;
    var params = new URLSearchParams({ action: 'hys_export_csv', start: start, end: end });
    window.location.href = 'api/ajax.php?' + params.toString();
}
</script>

<?php include HYS_ROOT . '/pages/_footer.php'; ?>
