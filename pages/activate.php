<?php
/**
 * 激活码页面
 */
if (!defined('HYS_ROOT')) {
    define('HYS_ROOT', dirname(__DIR__));
    require_once HYS_ROOT . '/config.php';
    require_once HYS_ROOT . '/includes/db.php';
    require_once HYS_ROOT . '/includes/functions.php';
    session_start();
    $db = HYS_DB::getInstance();
}

$activated = hys_is_activated();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'] ?? '';
    if ($code !== HYS_ACTIVATION_CODE) {
        $error = '激活码错误，请检查后重试。';
    } else {
        $hash = md5(HYS_ACTIVATION_CODE . hys_get_domain());
        $existing = $db->fetchRow("SELECT * FROM hys_settings WHERE `key` = 'activated'");
        if ($existing) {
            $db->update('hys_settings', ['value' => $hash], ['key' => 'activated']);
        } else {
            $db->insert('hys_settings', ['key' => 'activated', 'value' => $hash]);
        }
        $success = '激活成功！正在跳转...';
        $activated = true;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>幻隐网站统计 - 激活</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:linear-gradient(135deg,#0a0d14 0%,#111827 50%,#1a1f35 100%);color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.activate-wrap{width:100%;max-width:420px}
.activate-card{background:rgba(255,255,255,0.04);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,0.08);border-radius:20px;padding:40px 36px;box-shadow:0 20px 60px rgba(0,0,0,0.4)}
.activate-header{text-align:center;margin-bottom:28px}
.activate-header .icon{width:56px;height:56px;background:linear-gradient(135deg,#f59e0b,#f97316);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;box-shadow:0 8px 24px rgba(245,158,11,0.4)}
.activate-header h1{font-size:22px;color:#fff;font-weight:600}
.activate-header p{color:#64748b;font-size:13px;margin-top:6px}
.form-group{margin-bottom:18px}
.form-group label{display:block;font-size:13px;color:#94a3b8;margin-bottom:8px}
.form-group input{width:100%;padding:12px 14px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;font-size:14px;outline:none;letter-spacing:2px;text-align:center;transition:all .2s}
.form-group input:focus{border-color:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,0.15)}
.btn-activate{width:100%;padding:13px;border-radius:10px;background:linear-gradient(135deg,#f59e0b,#f97316);color:#fff;border:none;font-size:15px;font-weight:600;cursor:pointer;transition:all .2s;margin-top:8px}
.btn-activate:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(245,158,11,0.4)}
.error-msg{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);color:#ef4444;padding:10px 14px;border-radius:10px;font-size:13px;margin-bottom:16px;text-align:center}
.success-msg{background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);color:#10b981;padding:10px 14px;border-radius:10px;font-size:13px;margin-bottom:16px;text-align:center}
.status-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;font-size:12px;font-weight:500;margin-bottom:20px}
.status-active{background:rgba(16,185,129,0.15);color:#10b981}
.status-inactive{background:rgba(239,68,68,0.15);color:#ef4444}
.activate-footer{text-align:center;margin-top:24px;font-size:12px;color:#475569}
.activate-footer a{color:#6366f1;text-decoration:none}
</style>
</head>
<body>
<div class="activate-wrap">
    <div class="activate-card">
        <div class="activate-header">
            <div class="icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" width="28" height="28"><path d="M9 12l2 2 4-4"/><path d="M21 12c-1 0-3-1-3-3s2-3 3-3-1-3-3-3-3 2-3 3-3-1-3-3-3 1-3 3-2-1-3-1 1 3 3 3-1 3-1 3 2 3 3 3-1 3-3 3 1 3 3 3 3-2 3-3 3 1 3 3 3z"/></svg>
            </div>
            <h1>系统激活</h1>
            <p>请输入激活码以解锁全部功能</p>
        </div>

        <div style="text-align:center">
            <span class="status-badge <?php echo $activated ? 'status-active' : 'status-inactive'; ?>">
                <?php echo $activated ? '✓ 已激活' : '✗ 未激活'; ?>
            </span>
        </div>

        <?php if ($error): ?><div class="error-msg"><?php echo $error; ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success-msg"><?php echo $success; ?></div>
        <script>setTimeout(function(){window.location.href='index.php?page=dashboard';},1500);</script>
        <?php endif; ?>

        <?php if (!$activated): ?>
        <form method="post">
            <div class="form-group">
                <label>激活码</label>
                <input type="text" name="code" placeholder="请输入激活码" required autofocus>
            </div>
            <button type="submit" class="btn-activate">激 活</button>
        </form>
        <?php endif; ?>

        <div class="activate-footer">
            <a href="index.php?page=login">← 返回登录</a>
            <span style="margin:0 8px;color:#475569">|</span>
            <a href="https://zy.ayjrw.cn/?mod=buy&tid=1339" target="_blank" rel="noopener noreferrer">获取激活码</a>
        </div>
    </div>
</div>
</body>
</html>
