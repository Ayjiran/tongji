<?php
$page_title = '账号设置';
$active_nav  = 'settings';
$activated = hys_is_activated();

include HYS_ROOT . '/pages/_header.php';
?>

<div class="card" style="max-width:520px">
    <div class="card-header"><h3>自定义头像</h3></div>
    <form id="form-avatar" onsubmit="saveAvatar(event)">
        <div class="form-group"><label>头像图片 URL</label><input type="url" name="avatar_url" value="<?php echo h($auth->getAvatar()); ?>" placeholder="https://example.com/avatar.jpg"></div>
        <p class="text-muted text-sm" style="margin-bottom:12px">支持任意可公开访问的图片链接。留空则显示默认头像。</p>
        <button type="submit" class="btn btn-primary">保存头像</button>
    </form>
</div>

<div class="card" style="max-width:520px">
    <div class="card-header"><h3>修改密码</h3></div>
    <form id="form-password" onsubmit="changePassword(event)">
        <div class="form-group"><label>原密码</label><input type="password" name="old_password" required placeholder="输入原密码"></div>
        <div class="form-group"><label>新密码</label><input type="password" name="new_password" required placeholder="至少6位" minlength="6"></div>
        <div class="form-group"><label>确认新密码</label><input type="password" name="confirm" required placeholder="再次输入新密码"></div>
        <button type="submit" class="btn btn-primary">修改密码</button>
    </form>
</div>

<div class="card" style="max-width:520px">
    <div class="card-header"><h3>系统激活</h3></div>
    <p class="text-muted" style="font-size:14px;margin-bottom:12px">
        状态：<?php echo $activated ? '<span class="tag tag-success">已激活</span>' : '<span class="tag tag-danger">未激活</span>'; ?>
    </p>
    <?php if (!$activated): ?>
        <a href="index.php?page=activate" class="btn btn-primary">前往激活</a>
    <?php endif; ?>
</div>

<script>
async function saveAvatar(e) {
    e.preventDefault();
    const url = e.target.avatar_url.value.trim();
    const res = await HYS.apiPost('hys_save_avatar', { avatar_url: url });
    HYS.toast(res.message || (res.success ? '头像保存成功' : '保存失败'), res.success ? 'success' : 'error');
    if (res.success) location.reload();
}

async function changePassword(e) {
    e.preventDefault();
    const form = e.target;
    const oldPw = form.old_password.value;
    const newPw = form.new_password.value;
    const confirmPw = form.confirm.value;
    if (newPw !== confirmPw) { HYS.toast('两次密码不一致', 'error'); return; }
    if (newPw.length < 6) { HYS.toast('密码至少6位', 'error'); return; }

    const res = await HYS.apiPost('hys_change_password', {
        old_password: oldPw,
        new_password: newPw
    });
    HYS.toast(res.message || (res.success ? '密码修改成功' : '修改失败'), res.success ? 'success' : 'error');
    if (res.success) form.reset();
}
</script>

<?php include HYS_ROOT . '/pages/_footer.php'; ?>
