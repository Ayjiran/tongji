<?php
/**
 * 注册页面
 */
if (!defined('HYS_ROOT')) {
    define('HYS_ROOT', dirname(__DIR__));
    require_once HYS_ROOT . '/config.php';
    require_once HYS_ROOT . '/includes/db.php';
    require_once HYS_ROOT . '/includes/auth.php';
    require_once HYS_ROOT . '/includes/functions.php';
    session_start();
    $db   = HYS_DB::getInstance();
    $auth = new HYS_Auth($db);
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    if (empty($username) || empty($password)) {
        $error = '请填写所有字段';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = '用户名需 3-50 个字符';
    } elseif (!preg_match('/^[a-zA-Z0-9_\x{4e00}-\x{9fa5}]+$/u', $username)) {
        $error = '用户名仅支持字母、数字、下划线和中文';
    } elseif ($password !== $confirm) {
        $error = '两次密码输入不一致';
    } elseif (strlen($password) < 6) {
        $error = '密码长度至少6位';
    } else {
        $result = $auth->register($username, $password, $ip);
        if ($result['success']) {
            $success = '注册成功！正在跳转...';
            header('Refresh: 2; URL=index.php?page=dashboard');
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>注册 - 幻隐网站统计</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:linear-gradient(135deg,#0a0d14 0%,#111827 50%,#1a1f35 100%);color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;overflow:hidden}
.bg-orb{position:fixed;border-radius:50%;filter:blur(80px);opacity:.4;z-index:0}
.orb-1{width:400px;height:400px;background:#6366f1;top:-100px;left:-100px}
.orb-2{width:300px;height:300px;background:#8b5cf6;bottom:-80px;right:-60px}
.register-wrap{position:relative;z-index:1;width:100%;max-width:420px}
.register-card{background:rgba(255,255,255,0.04);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,0.08);border-radius:20px;padding:40px 36px;box-shadow:0 20px 60px rgba(0,0,0,0.4)}
.register-header{text-align:center;margin-bottom:32px}
.register-header h1{font-size:22px;color:#fff;font-weight:600}
.register-header p{color:#64748b;font-size:13px;margin-top:6px}
.form-group{margin-bottom:18px}
.form-group label{display:block;font-size:13px;color:#94a3b8;margin-bottom:8px}
.form-group input{width:100%;padding:12px 14px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;font-size:14px;outline:none;transition:all .2s}
.form-group input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,0.15);background:rgba(255,255,255,0.07)}
.btn-register{width:100%;padding:13px;border-radius:10px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;font-size:15px;font-weight:600;cursor:pointer;transition:all .2s;margin-top:8px}
.btn-register:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(99,102,241,0.4)}
.error-msg{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);color:#ef4444;padding:10px 14px;border-radius:10px;font-size:13px;margin-bottom:16px;text-align:center}
.success-msg{background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);color:#10b981;padding:10px 14px;border-radius:10px;font-size:13px;margin-bottom:16px;text-align:center}
.register-footer{text-align:center;margin-top:24px;font-size:12px;color:#475569}
.register-footer a{color:#6366f1;text-decoration:none}
</style>
</head>
<body>
<div class="bg-orb orb-1"></div>
<div class="bg-orb orb-2"></div>
<div class="register-wrap">
    <div class="register-card">
        <div class="register-header">
            <img src="assets/icon.png" alt="幻隐统计" width="64" height="64" style="border-radius:16px;display:block;margin:0 auto 16px;box-shadow:0 8px 24px rgba(99,102,241,0.4)">
            <h1>创建账号</h1>
            <p>注册幻隐网站统计系统</p>
        </div>
        <?php if ($error): ?><div class="error-msg"><?php echo h($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success-msg"><?php echo h($success); ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label>用户名</label>
                <input type="text" name="username" placeholder="3-50个字符，支持中文" required autofocus minlength="3" maxlength="50">
            </div>
            <div class="form-group">
                <label>密码</label>
                <input type="password" name="password" placeholder="至少6位" required minlength="6">
            </div>
            <div class="form-group">
                <label>确认密码</label>
                <input type="password" name="confirm" placeholder="再次输入密码" required>
            </div>
            <button type="submit" class="btn-register">注 册</button>
        </form>
        <div class="register-footer">
            已有账号？<a href="index.php?page=login">立即登录 →</a>
        </div>
    </div>
</div>
</body>
</html>
