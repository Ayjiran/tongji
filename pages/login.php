<?php
/**
 * 登录页面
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

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if ($auth->login($username, $password)) {
        header('Location: index.php?page=dashboard');
        exit;
    } else {
        $error = '用户名或密码错误';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>幻隐网站统计 - 登录</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:linear-gradient(135deg,#0a0d14 0%,#111827 50%,#1a1f35 100%);color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;overflow:hidden}
.bg-orb{position:fixed;border-radius:50%;filter:blur(80px);opacity:.4;z-index:0}
.orb-1{width:400px;height:400px;background:#6366f1;top:-100px;left:-100px}
.orb-2{width:300px;height:300px;background:#8b5cf6;bottom:-80px;right:-60px}
.login-wrap{position:relative;z-index:1;width:100%;max-width:400px}
.login-card{background:rgba(255,255,255,0.04);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,0.08);border-radius:20px;padding:40px 36px;box-shadow:0 20px 60px rgba(0,0,0,0.4)}
.login-header{text-align:center;margin-bottom:32px}
.login-header .logo{width:56px;height:56px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;box-shadow:0 8px 24px rgba(99,102,241,0.4)}
.login-header h1{font-size:22px;color:#fff;font-weight:600}
.login-header p{color:#64748b;font-size:13px;margin-top:6px}
.form-group{margin-bottom:18px}
.form-group label{display:block;font-size:13px;color:#94a3b8;margin-bottom:8px}
.input-wrap{position:relative}
.input-wrap svg{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#64748b;width:18px;height:18px}
.form-group input{width:100%;padding:12px 14px 12px 44px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;font-size:14px;outline:none;transition:all .2s}
.form-group input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,0.15);background:rgba(255,255,255,0.07)}
.btn-login{width:100%;padding:13px;border-radius:10px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;font-size:15px;font-weight:600;cursor:pointer;transition:all .2s;margin-top:8px}
.btn-login:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(99,102,241,0.4)}
.error-msg{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);color:#ef4444;padding:10px 14px;border-radius:10px;font-size:13px;margin-bottom:16px;text-align:center}
.login-footer{text-align:center;margin-top:24px;font-size:12px;color:#475569}
.login-footer a{color:#6366f1;text-decoration:none}
</style>
</head>
<body>
<div class="bg-orb orb-1"></div>
<div class="bg-orb orb-2"></div>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-header">
            <img src="assets/icon.png" alt="幻隐统计" width="64" height="64" style="border-radius:16px;display:block;margin:0 auto 16px;box-shadow:0 8px 24px rgba(99,102,241,0.4)">
            <h1>幻隐网站统计</h1>
            <p>独立网站访问分析平台</p>
        </div>
        <?php if ($error): ?><div class="error-msg"><?php echo $error; ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label>用户名</label>
                <div class="input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <input type="text" name="username" placeholder="请输入用户名" required autofocus>
                </div>
            </div>
            <div class="form-group">
                <label>密码</label>
                <div class="input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <input type="password" name="password" placeholder="请输入密码" required>
                </div>
            </div>
            <button type="submit" class="btn-login">登 录</button>
        </form>
        <div class="login-footer">
            还没有账号？<a href="index.php?page=register">立即注册 →</a>
            <br><br>
            <a href="index.php?page=activate">激活码激活 →</a>
        </div>
    </div>
</div>
</body>
</html>
