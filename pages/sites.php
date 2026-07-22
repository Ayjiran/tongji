<?php
$page_title = '站点管理';
$active_nav  = 'sites';
$siteMgr = new HYS_Site($db);
$userId = $auth->getUserId();
$sites = $auth->isAdmin() ? $siteMgr->getAll() : $siteMgr->getAll($userId);
$activated = hys_is_activated();
$canAddSite = hys_can_add_site($userId);

// Fetch summary stats for all sites
$summary = [];
if ($activated && !empty($sites)) {
    $stats = new HYS_Stats($db, 0);
    $summary = $stats->get_sites_summary();
}

include HYS_ROOT . '/pages/_header.php';
?>

<div class="section-header">
    <h2>我的站点 (<?php echo count($sites); ?>)</h2>
    <div style="display:flex;gap:12px;align-items:center">
        <div class="search-bar" style="margin-bottom:0;min-width:240px">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="sites-search" placeholder="搜索站点名称或域名..." oninput="filterSites()">
        </div>
        <?php if ($canAddSite): ?>
        <button class="btn btn-primary" onclick="HYS.openModal('modal-site')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            创建站点
        </button>
        <?php else: ?>
        <button class="btn btn-primary" onclick="showActivatePrompt()" title="免费版仅支持 1 个站点">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            创建站点
        </button>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($sites)): ?>
<div class="card empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2" width="64" height="64"><path d="M12 1v10m0 0l-3-3m3 3l3-3M5 22h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2v13a2 2 0 002 2z"/></svg>
    <h3>还没有站点</h3>
    <p>创建您的第一个站点，然后在其页面中嵌入追踪代码，即可开始收集访问数据。</p>
    <?php if ($canAddSite): ?>
    <button class="btn btn-primary" onclick="HYS.openModal('modal-site')">创建第一个站点</button>
    <?php else: ?>
    <button class="btn btn-primary" onclick="showActivatePrompt()" title="免费版仅支持 1 个站点">创建站点</button>
    <?php endif; ?>
</div>
<?php else: ?>

<div class="grid-3" id="sites-grid">
    <?php foreach ($sites as $site):
        $s = isset($summary[$site->id]) ? $summary[$site->id] : (object)['today_pv'=>0,'today_uv'=>0,'total_pv'=>0,'total_uv'=>0];
    ?>
    <div class="site-card" data-id="<?php echo $site->id; ?>"
        data-name="<?php echo strtolower(h($site->name)); ?>"
        data-url="<?php echo strtolower(h($site->url)); ?>"
        onclick="location.href='index.php?page=site-stats&id=<?php echo $site->id; ?>'">
        <div class="sc-head">
            <div>
                <div class="sc-name"><?php echo h($site->name); ?></div>
                <div class="sc-url mt-1"><?php echo h($site->url ?: '未设置域名'); ?></div>
            </div>
            <div class="sc-status sc-status-active" title="正常"></div>
        </div>
        <div class="sc-stats">
            <div class="sc-stat">
                <div class="ss-value"><?php echo number_format($s->today_pv); ?></div>
                <div class="ss-label">今日 PV</div>
            </div>
            <div class="sc-stat">
                <div class="ss-value"><?php echo number_format($s->today_uv); ?></div>
                <div class="ss-label">今日 UV</div>
            </div>
            <div class="sc-stat">
                <div class="ss-value"><?php echo number_format($s->total_pv); ?></div>
                <div class="ss-label">总 PV</div>
            </div>
            <div class="sc-stat">
                <div class="ss-value"><?php echo number_format($s->total_uv); ?></div>
                <div class="ss-label">总 UV</div>
            </div>
        </div>
        <div class="sc-meta">
            <span class="sc-key"><?php echo h($site->site_key); ?></span>
            <span class="sc-date">创建于 <?php echo date('Y-m-d', strtotime($site->created_at)); ?></span>
        </div>
        <div class="sc-actions" onclick="event.stopPropagation()">
            <a href="index.php?page=site-stats&id=<?php echo $site->id; ?>" class="btn btn-sm btn-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>统计
            </a>
            <button class="btn btn-sm btn-secondary" onclick="embedCode('<?php echo $site->site_key; ?>')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>代码
            </button>
            <button class="btn btn-sm btn-secondary" onclick="editSite(<?php echo $site->id; ?>,'<?php echo addslashes($site->name); ?>','<?php echo addslashes($site->url); ?>')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            </button>
            <button class="btn btn-sm btn-danger" onclick="deleteSite(<?php echo $site->id; ?>,'<?php echo addslashes($site->name); ?>')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
            </button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div id="sites-empty" class="card empty-state d-none">
    <svg viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2" width="48" height="48"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <p>没有匹配的站点</p>
</div>

<?php endif; ?>

<!-- 创建/编辑站点模态框 -->
<div class="modal-overlay" id="modal-site">
    <div class="modal">
        <h3 id="modal-site-title">创建站点</h3>
        <form id="form-site" onsubmit="submitSite(event)">
            <input type="hidden" name="id" id="site-edit-id">
            <div class="form-group"><label>网站名称 *</label><input type="text" name="name" id="site-name" required placeholder="例如：我的博客"></div>
            <div class="form-group"><label>网站地址</label><input type="text" name="url" id="site-url" placeholder="例如：https://example.com"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary modal-close" onclick="HYS.closeModal('modal-site')">取消</button>
                <button type="submit" class="btn btn-primary">保存</button>
            </div>
        </form>
    </div>
</div>

<!-- 嵌入代码模态框 -->
<div class="modal-overlay" id="modal-embed">
    <div class="modal">
        <h3>网站植入代码</h3>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px">将以下代码添加到网站的 &lt;/body&gt; 标签之前：</p>
        <div class="code-block"><span id="embed-code-text"></span><button class="copy-btn" id="btn-copy-embed">复制</button></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary modal-close" onclick="HYS.closeModal('modal-embed')">关闭</button>
        </div>
    </div>
</div>

<script>
function showActivatePrompt() {
    if (confirm('免费版仅支持 1 个站点，创建更多站点需要激活系统。是否前往激活？')) {
        location.href = 'index.php?page=activate';
    }
}

function filterSites() {
    var q = document.getElementById('sites-search').value.trim().toLowerCase();
    var cards = document.querySelectorAll('#sites-grid .site-card');
    var emptyEl = document.getElementById('sites-empty');
    // 空搜索词：显示全部站点，隐藏空状态提示
    if (!q) {
        cards.forEach(function(c) { c.style.display = ''; });
        if (emptyEl) emptyEl.classList.add('d-none');
        return;
    }
    var any = false;
    cards.forEach(function(c) {
        var name = c.getAttribute('data-name') || '';
        var url  = c.getAttribute('data-url') || '';
        var show = name.includes(q) || url.includes(q);
        c.style.display = show ? '' : 'none';
        if (show) any = true;
    });
    if (emptyEl) emptyEl.classList.toggle('d-none', any);
}

// 页面加载时初始化搜索状态，防止浏览器自动填充导致异常
document.addEventListener('DOMContentLoaded', function() {
    var searchInput = document.getElementById('sites-search');
    if (searchInput && searchInput.value) {
        filterSites();
    }
});

async function submitSite(e) {
    e.preventDefault();
    var id = document.getElementById('site-edit-id').value;
    var name = document.getElementById('site-name').value;
    var url = document.getElementById('site-url').value;
    var action = id ? 'hys_update_site' : 'hys_create_site';
    var res = await HYS.apiPost(action, { id: id, name: name, url: url });
    HYS.toast(res.message || (res.success ? '操作成功' : '操作失败'), res.success ? 'success' : 'error');
    if (res.success) setTimeout(function() { location.reload(); }, 500);
}

function editSite(id, name, url) {
    document.getElementById('modal-site-title').textContent = '编辑站点';
    document.getElementById('site-edit-id').value = id;
    document.getElementById('site-name').value = name;
    document.getElementById('site-url').value = url;
    HYS.openModal('modal-site');
}

async function deleteSite(id, name) {
    if (!confirm('确定删除站点「' + name + '」？此操作将同时删除该站点的所有统计数据。')) return;
    var res = await HYS.apiPost('hys_delete_site', { id: id });
    HYS.toast(res.message, res.success ? 'success' : 'error');
    if (res.success) setTimeout(function() { location.reload(); }, 500);
}

async function regenKey(id) {
    if (!confirm('重置站点Key后需要更新网站上的追踪代码，确定继续？')) return;
    var res = await HYS.apiPost('hys_regenerate_key', { id: id });
    HYS.toast(res.message, res.success ? 'success' : 'error');
    if (res.success) setTimeout(function() { location.reload(); }, 500);
}

function embedCode(key) {
    var base = window.location.origin + window.location.pathname.replace(/\/[^/]*$/, '');
    var code = '<script>\nwindow._hys = window._hys || [];\n(function() {\n  var el = document.createElement(\'script\');\n  el.async = true;\n  el.src = \'' + base + '/api/track-script.php?key=' + key + '\';\n  document.head.appendChild(el);\n})();\n<\/script>';
    document.getElementById('embed-code-text').textContent = code;
    document.getElementById('btn-copy-embed').onclick = function() { HYS.copyText(code); };
    HYS.openModal('modal-embed');
}

// Reset form when opening modal for create
document.querySelector('#modal-site .btn-secondary')?.addEventListener('click', function() {
    document.getElementById('modal-site-title').textContent = '创建站点';
    document.getElementById('site-edit-id').value = '';
    document.getElementById('site-name').value = '';
    document.getElementById('site-url').value = '';
});
</script>

<?php include HYS_ROOT . '/pages/_footer.php'; ?>
