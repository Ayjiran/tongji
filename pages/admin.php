<?php
$page_title = '管理员面板';
$active_nav  = 'admin';

// 仅管理员可访问
if (!$auth->isAdmin()) {
    header('Location: index.php?page=dashboard');
    exit;
}

$users = $auth->getAllUsers();
$siteMgr = new HYS_Site($db);

include HYS_ROOT . '/pages/_header.php';
?>

<div class="section-header">
    <h2>管理员面板</h2>
    <span class="tag tag-accent">管理员</span>
</div>

<div class="card">
    <div class="card-header"><h3>用户列表（共 <?php echo count($users); ?> 人）</h3></div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户名</th>
                    <th>头像</th>
                    <th>注册时间</th>
                    <th>站点数</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u):
                    $sites  = $siteMgr->getAll($u->id);
                    $count  = count($sites);
                ?>
                <tr>
                    <td><?php echo $u->id; ?><?php echo $u->id === 1 ? ' <span class="tag tag-warning">管理员</span>' : ''; ?></td>
                    <td><?php echo h($u->username); ?></td>
                    <td><?php echo !empty($u->avatar) ? '<img src="' . h($u->avatar) . '" width="28" height="28" style="border-radius:6px;object-fit:cover">' : '<span class="text-muted">未设置</span>'; ?></td>
                    <td><?php echo h($u->created_at); ?></td>
                    <td><?php echo $count; ?></td>
                    <td>
                        <button class="btn btn-sm btn-secondary" onclick="toggleUserSites(<?php echo $u->id; ?>)">查看站点</button>
                    </td>
                </tr>
                <tr id="sites-row-<?php echo $u->id; ?>" class="d-none">
                    <td colspan="6" style="padding:0">
                        <div style="padding:12px 16px;background:var(--bg-tertiary);border-radius:8px;margin:4px 0">
                            <?php if ($count > 0): ?>
                                <table style="font-size:12px">
                                    <thead><tr><th>站点名</th><th>URL</th><th>今日PV</th><th>今日UV</th><th>总PV</th><th>总UV</th></tr></thead>
                                    <tbody>
                                        <?php
                                        $stats = new HYS_Stats($db);
                                        $summary = $stats->get_sites_summary();
                                        foreach ($sites as $st):
                                            $sm = $summary[$st->id] ?? (object)['today_pv'=>0,'today_uv'=>0,'total_pv'=>0,'total_uv'=>0];
                                        ?>
                                        <tr>
                                            <td><?php echo h($st->name); ?></td>
                                            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis"><?php echo h($st->url ?: '-'); ?></td>
                                            <td><?php echo number_format($sm->today_pv); ?></td>
                                            <td><?php echo number_format($sm->today_uv); ?></td>
                                            <td><?php echo number_format($sm->total_pv); ?></td>
                                            <td><?php echo number_format($sm->total_uv); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p class="text-muted text-sm">该用户暂无站点</p>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleUserSites(uid) {
    var row = document.getElementById('sites-row-' + uid);
    if (row) row.classList.toggle('d-none');
}

async function deleteUser(uid, username) {
    if (!confirm('确定要永久删除用户「' + username + '」吗？\n\n该用户的所有站点和统计数据将被一并删除，此操作不可撤销！')) return;
    if (!confirm('再次确认：真的要删除用户「' + username + '」吗？')) return;
    var res = await HYS.apiPost('hys_admin_delete_user', { user_id: uid });
    HYS.toast(res.message || '删除成功', res.success ? 'success' : 'error');
    if (res.success) setTimeout(function() { location.reload(); }, 1000);
}
</script>

<?php include HYS_ROOT . '/pages/_footer.php'; ?>
