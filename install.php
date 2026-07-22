<?php
/**
 * 幻隐网站统计 - 安装向导
 */
define('HYS_ROOT', __DIR__);
define('HYS_CONFIG', HYS_ROOT . '/config.php');

$lock_file = HYS_ROOT . '/install.lock';

// 强制重新安装
$force = ($_GET['force'] ?? '') === '1';
if ($force) {
    @unlink($lock_file);
}

$step = (int)($_GET['step'] ?? 1);
$error = '';
$success = false;
$success_username = '';

// Step 2 的表单输入
$table_action = $_POST['table_action'] ?? '';
$db_host = trim($_POST['db_host'] ?? 'localhost');
$db_port = trim($_POST['db_port'] ?? '3306');
$db_name = trim($_POST['db_name'] ?? '');
$db_user = trim($_POST['db_user'] ?? '');
$db_pass = $_POST['db_pass'] ?? '';
$admin_user = trim($_POST['admin_user'] ?? '');
$admin_pass = $_POST['admin_pass'] ?? '';
$admin_confirm = $_POST['admin_confirm'] ?? '';

// 锁文件存在 → 已安装页面
$show_locked = file_exists($lock_file);

// Step 1: 环境检查
$checks = [
    'php_version'  => version_compare(PHP_VERSION, '7.4.0', '>='),
    'pdo_mysql'    => extension_loaded('pdo_mysql'),
    'json'         => extension_loaded('json'),
    'mbstring'     => extension_loaded('mbstring'),
    'curl'         => extension_loaded('curl') || ini_get('allow_url_fopen'),
    'session'      => true,
    'dir_writable' => is_writable(HYS_ROOT),
];
$all_ok = !in_array(false, $checks, true);

// Step 2: 安装执行
if (!$show_locked && $step == 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($db_host) || empty($db_name) || empty($db_user)) {
        $error = '请填写数据库主机、数据库名和数据库用户名。';
    } elseif (empty($admin_user) || empty($admin_pass)) {
        $error = '请填写管理员用户名和密码。';
    } elseif ($admin_pass !== $admin_confirm) {
        $error = '两次管理员密码输入不一致。';
    } elseif (strlen($admin_pass) < 6) {
        $error = '管理员密码长度至少6位。';
    } else {
        try {
            $dsn = "mysql:host=$db_host;port=$db_port;charset=utf8mb4";
            $pdo = new PDO($dsn, $db_user, $db_pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);

            // 创建数据库
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$db_name`");

            // 检查表是否已存在且有数据
            $existing_tables = [];
            try {
                $tblResult = $pdo->query("SHOW TABLES LIKE 'hys_%'");
                $existing_tables = $tblResult->fetchAll(PDO::FETCH_COLUMN);
            } catch (Exception $e) {}

            $has_existing_data = false;
            if (!empty($existing_tables)) {
                try {
                    $cnt = $pdo->query("SELECT COUNT(*) FROM hys_users")->fetchColumn();
                    if ($cnt > 0) $has_existing_data = true;
                    else {
                        $cnt = $pdo->query("SELECT COUNT(*) FROM hys_stats_stats")->fetchColumn();
                        if ($cnt > 0) $has_existing_data = true;
                    }
                } catch (Exception $e) {}
            }

            // 如果已有数据且用户未做选择 → 返回选择页面
            if ($has_existing_data && !in_array($table_action, ['overwrite', 'skip'])) {
                $require_choice = true;
            } else {
                $require_choice = false;

                if ($table_action === 'overwrite') {
                    $pdo->exec("DROP TABLE IF EXISTS hys_stats_stats");
                    $pdo->exec("DROP TABLE IF EXISTS hys_stats_sessions");
                    $pdo->exec("DROP TABLE IF EXISTS hys_sites");
                    $pdo->exec("DROP TABLE IF EXISTS hys_settings");
                    $pdo->exec("DROP TABLE IF EXISTS hys_cache");
                    $pdo->exec("DROP TABLE IF EXISTS hys_registrations");
                    $pdo->exec("DROP TABLE IF EXISTS hys_users");
                }

                $pdo->exec("CREATE TABLE IF NOT EXISTS `hys_users` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `username` VARCHAR(50) NOT NULL UNIQUE,
                    `password` VARCHAR(255) NOT NULL,
                    `avatar` VARCHAR(500) NOT NULL DEFAULT '',
                    `created_at` DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $pdo->exec("CREATE TABLE IF NOT EXISTS `hys_registrations` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT UNSIGNED NOT NULL,
                    `ip` VARCHAR(45) NOT NULL DEFAULT '',
                    `created_at` DATETIME NOT NULL,
                    INDEX `idx_ip_created` (`ip`, `created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $pdo->exec("CREATE TABLE IF NOT EXISTS `hys_sites` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                    `name` VARCHAR(200) NOT NULL,
                    `url` VARCHAR(500) NOT NULL DEFAULT '',
                    `site_key` VARCHAR(64) NOT NULL UNIQUE,
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NOT NULL,
                    INDEX `idx_site_key` (`site_key`),
                    INDEX `idx_user_id` (`user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $pdo->exec("CREATE TABLE IF NOT EXISTS `hys_settings` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `key` VARCHAR(100) NOT NULL UNIQUE,
                    `value` TEXT NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $pdo->exec("CREATE TABLE IF NOT EXISTS `hys_cache` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `key` VARCHAR(200) NOT NULL UNIQUE,
                    `value` TEXT NOT NULL,
                    `expire` INT UNSIGNED NOT NULL DEFAULT 0,
                    INDEX `idx_expire` (`expire`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $pdo->exec("CREATE TABLE IF NOT EXISTS `hys_stats_stats` (
                    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `site_id` INT UNSIGNED NOT NULL DEFAULT 0,
                    `session_id` VARCHAR(64) NOT NULL DEFAULT '',
                    `ip` VARCHAR(45) NOT NULL DEFAULT '',
                    `user_agent` TEXT NOT NULL,
                    `referer` TEXT NOT NULL,
                    `request_uri` VARCHAR(500) NOT NULL DEFAULT '/',
                    `browser` VARCHAR(50) NOT NULL DEFAULT '',
                    `os` VARCHAR(50) NOT NULL DEFAULT '',
                    `device` VARCHAR(20) NOT NULL DEFAULT 'Desktop',
                    `screen_resolution` VARCHAR(20) NOT NULL DEFAULT '',
                    `color_depth` VARCHAR(10) NOT NULL DEFAULT '',
                    `language` VARCHAR(20) NOT NULL DEFAULT '',
                    `country` VARCHAR(100) NOT NULL DEFAULT '',
                    `region` VARCHAR(100) NOT NULL DEFAULT '',
                    `city` VARCHAR(100) NOT NULL DEFAULT '',
                    `search_keyword` VARCHAR(200) NOT NULL DEFAULT '',
                    `is_new` TINYINT(1) NOT NULL DEFAULT 0,
                    `is_bot` TINYINT(1) NOT NULL DEFAULT 0,
                    `visit_date` DATE NOT NULL,
                    `visit_time` DATETIME NOT NULL,
                    INDEX `idx_site_id` (`site_id`),
                    INDEX `idx_ip` (`ip`),
                    INDEX `idx_session_id` (`session_id`),
                    INDEX `idx_visit_date` (`visit_date`),
                    INDEX `idx_visit_time` (`visit_time`),
                    INDEX `idx_is_new` (`is_new`),
                    INDEX `idx_country` (`country`),
                    INDEX `idx_is_bot` (`is_bot`),
                    INDEX `idx_request_uri` (`request_uri`(191))
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $pdo->exec("CREATE TABLE IF NOT EXISTS `hys_stats_sessions` (
                    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `site_id` INT UNSIGNED NOT NULL DEFAULT 0,
                    `session_id` VARCHAR(64) NOT NULL DEFAULT '',
                    `ip` VARCHAR(45) NOT NULL DEFAULT '',
                    `visit_path` TEXT NOT NULL,
                    `page_count` INT UNSIGNED NOT NULL DEFAULT 1,
                    `total_duration` INT UNSIGNED NOT NULL DEFAULT 0,
                    `entry_page` VARCHAR(500) NOT NULL DEFAULT '',
                    `exit_page` VARCHAR(500) NOT NULL DEFAULT '',
                    `is_bounce` TINYINT(1) NOT NULL DEFAULT 0,
                    `session_date` DATE NOT NULL,
                    `session_time` DATETIME NOT NULL,
                    `updated_time` DATETIME NOT NULL,
                    INDEX `idx_site_id` (`site_id`),
                    INDEX `idx_session_id` (`session_id`),
                    INDEX `idx_session_date` (`session_date`),
                    INDEX `idx_is_bounce` (`is_bounce`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                // 创建管理员（如果不存在）
                $stmt = $pdo->prepare("SELECT id FROM hys_users WHERE username = ?");
                $stmt->execute([$admin_user]);
                if (!$stmt->fetch()) {
                    $stmt = $pdo->prepare("INSERT INTO hys_users (username, password, created_at) VALUES (?, ?, ?)");
                    $stmt->execute([$admin_user, password_hash($admin_pass, PASSWORD_BCRYPT), date('Y-m-d H:i:s')]);
                }

                // 把数据库连接信息和管理员账号回写进 config.php
                $config_content = file_get_contents(HYS_CONFIG);
                $config_content = preg_replace("/^define\('DB_HOST'.*$/m", "define('DB_HOST', '" . addcslashes($db_host, "\\'") . "');", $config_content);
                $config_content = preg_replace("/^define\('DB_PORT'.*$/m", "define('DB_PORT', '" . addcslashes($db_port, "\\'") . "');", $config_content);
                $config_content = preg_replace("/^define\('DB_NAME'.*$/m", "define('DB_NAME', '" . addcslashes($db_name, "\\'") . "');", $config_content);
                $config_content = preg_replace("/^define\('DB_USER'.*$/m", "define('DB_USER', '" . addcslashes($db_user, "\\'") . "');", $config_content);
                $config_content = preg_replace("/^define\('DB_PASS'.*$/m", "define('DB_PASS', '" . addcslashes($db_pass, "\\'") . "');", $config_content);
                $config_content = preg_replace("/^define\('ADMIN_USER'.*$/m", "define('ADMIN_USER', '" . addcslashes($admin_user, "\\'") . "');", $config_content);
                $config_content = preg_replace("/^define\('ADMIN_PASS'.*$/m", "define('ADMIN_PASS', '" . addcslashes($admin_pass, "\\'") . "');", $config_content);
                file_put_contents(HYS_CONFIG, $config_content);

                // 创建安装锁文件
                if (file_put_contents($lock_file, date('Y-m-d H:i:s')) === false) {
                    throw new Exception('无法创建安装锁文件 install.lock，请检查目录权限。');
                }
                $success = true;
                $success_username = $admin_user;
            }
        } catch (Exception $e) {
            $error = '安装失败：' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>幻隐网站统计 - 安装向导</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:linear-gradient(135deg,#0a0d14 0%,#111827 100%);color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.install-wrap{width:100%;max-width:560px}
.install-header{text-align:center;margin-bottom:32px}
.install-header h1{font-size:26px;color:#fff;display:flex;align-items:center;justify-content:center;gap:10px}
.install-header h1 svg{color:#6366f1}
.install-header p{color:#64748b;margin-top:8px;font-size:14px}
.install-card{background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:16px;padding:32px}
.steps{display:flex;gap:8px;margin-bottom:28px}
.step{flex:1;height:4px;background:rgba(255,255,255,0.08);border-radius:2px;transition:background .3s}
.step.active{background:#6366f1}
.step.done{background:#10b981}
h2{font-size:18px;color:#fff;margin-bottom:20px}
.checks{list-style:none}
.checks li{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.04);font-size:13px}
.check-icon{width:20px;height:20px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.check-pass{color:#10b981}
.check-fail{color:#ef4444}
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:13px;color:#94a3b8;margin-bottom:6px}
.form-group input{width:100%;padding:10px 14px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;font-size:14px;outline:none;transition:border-color .2s}
.form-group input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,0.15)}
.form-row{display:flex;gap:12px}
.form-row .form-group{flex:1}
.section-title{font-size:13px;color:#6366f1;margin:20px 0 12px;display:flex;align-items:center;gap:6px;font-weight:500}
.section-title svg{flex-shrink:0}
.section-title:first-child{margin-top:0}
.divider{border-top:1px solid rgba(255,255,255,0.06);margin:20px 0}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:12px 28px;border-radius:8px;font-size:15px;font-weight:500;cursor:pointer;border:none;transition:all .2s;text-decoration:none;font-family:inherit}
.btn-primary{background:#6366f1;color:#fff;width:100%}
.btn-primary:hover{background:#4f46e5;box-shadow:0 0 20px rgba(99,102,241,0.3)}
.btn-secondary{background:rgba(255,255,255,0.08);color:#e2e8f0;border:1px solid rgba(255,255,255,0.12);width:100%}
.btn-secondary:hover{background:rgba(255,255,255,0.12)}
.btn-danger{background:rgba(239,68,68,0.15);color:#ef4444;border:1px solid rgba(239,68,68,0.25);width:100%}
.btn-danger:hover{background:rgba(239,68,68,0.25)}
.btn:disabled{opacity:.5;cursor:not-allowed}
.error-msg{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);color:#ef4444;padding:12px;border-radius:8px;font-size:13px;margin-bottom:16px}
.warn-msg{background:rgba(251,191,36,0.1);border:1px solid rgba(251,191,36,0.2);color:#fbbf24;padding:16px;border-radius:8px;font-size:13px;margin-bottom:16px;line-height:1.6}
.success-msg{text-align:center;padding:40px 0}
.success-msg svg{color:#10b981;margin-bottom:16px}
.success-msg h2{color:#10b981}
.success-msg p{color:#94a3b8;margin-top:8px;margin-bottom:24px}
.hint{font-size:12px;color:#64748b;margin-top:4px}
.code-block{background:rgba(0,0,0,0.3);border:1px solid rgba(255,255,255,0.1);border-radius:8px;padding:16px;margin:12px 0;overflow-x:auto}
.code-block code{font-family:'SF Mono',Monaco,Menlo,monospace;font-size:12px;color:#e2e8f0;white-space:pre-wrap;word-break:break-all}
.locked-icon{margin-bottom:16px;color:#f59e0b}
.locked-icon svg{width:48px;height:48px}
.action-row{display:flex;gap:12px;margin-top:16px}
.action-row .btn{flex:1}
.choice-card{border:1px solid rgba(251,191,36,0.2);border-radius:12px;padding:20px;margin-bottom:16px;background:rgba(251,191,36,0.05)}
.choice-card h3{font-size:15px;color:#fbbf24;margin-bottom:8px;display:flex;align-items:center;gap:8px}
.choice-card p{font-size:13px;color:#94a3b8;line-height:1.6}
.info-row{display:flex;align-items:center;gap:8px;padding:8px 12px;background:rgba(99,102,241,0.08);border-radius:8px;margin-bottom:16px;font-size:13px}
.info-row svg{color:#6366f1;flex-shrink:0}
</style>
</head>
<body>
<div class="install-wrap">
    <div class="install-header">
        <h1>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="28" height="28">
                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
            </svg>
            幻隐网站统计
        </h1>
        <p>独立网站统计系统 - 安装向导</p>
    </div>

    <?php if ($show_locked): ?>
    <div class="install-card">
        <div class="success-msg">
            <div class="locked-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="48" height="48">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
            </div>
            <h2 style="color:#fbbf24">系统已安装</h2>
            <p>幻隐网站统计系统已完成安装。</p>
            <a href="index.php" class="btn btn-primary" style="display:inline-flex;width:auto">进入系统</a>
        </div>
        <div style="border-top:1px solid rgba(255,255,255,0.06);margin-top:24px;padding-top:20px">
            <p style="font-size:13px;color:#64748b;text-align:center;margin-bottom:12px">如需重新安装：</p>
            <a href="?force=1" class="btn btn-danger" style="display:inline-flex" onclick="return confirm('重新安装将删除安装锁文件，安装时会检测数据库已有内容并提供覆盖/跳过选项。\n确定继续？')">重新安装</a>
        </div>
    </div>

    <?php elseif ($success): ?>
    <div class="install-card">
        <div class="success-msg">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="48" height="48"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <h2>安装完成</h2>
            <p>数据库表已创建，管理员账号「<?php echo htmlspecialchars($success_username); ?>」已就绪。</p>
            <p style="font-size:12px;color:#64748b">数据库连接信息和管理员账号已自动写入 config.php。</p>
            <a href="index.php" class="btn btn-primary" style="display:inline-flex;text-decoration:none;width:auto">进入系统</a>
        </div>
    </div>

    <?php elseif (isset($require_choice) && $require_choice): ?>
    <div class="install-card">
        <div class="steps">
            <div class="step done"></div>
            <div class="step active"></div>
        </div>
        <div class="choice-card">
            <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>数据库已有数据</h3>
            <p>检测到数据库 <code style="color:#fbbf24"><?php echo htmlspecialchars($db_name); ?></code> 中已存在幻隐统计的数据表，请选择处理方式：</p>
        </div>
        <form method="post" action="?step=2">
            <input type="hidden" name="db_host" value="<?php echo htmlspecialchars($db_host); ?>">
            <input type="hidden" name="db_port" value="<?php echo htmlspecialchars($db_port); ?>">
            <input type="hidden" name="db_name" value="<?php echo htmlspecialchars($db_name); ?>">
            <input type="hidden" name="db_user" value="<?php echo htmlspecialchars($db_user); ?>">
            <input type="hidden" name="db_pass" value="<?php echo htmlspecialchars($db_pass); ?>">
            <input type="hidden" name="admin_user" value="<?php echo htmlspecialchars($admin_user); ?>">
            <input type="hidden" name="admin_pass" value="<?php echo htmlspecialchars($admin_pass); ?>">
            <input type="hidden" name="admin_confirm" value="<?php echo htmlspecialchars($admin_confirm); ?>">
            <input type="hidden" name="table_action" value="overwrite">
            <button type="submit" class="btn btn-danger" style="margin-bottom:12px">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" style="margin-right:6px"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                覆盖安装（删除旧表，重新创建）
            </button>
        </form>
        <form method="post" action="?step=2">
            <input type="hidden" name="db_host" value="<?php echo htmlspecialchars($db_host); ?>">
            <input type="hidden" name="db_port" value="<?php echo htmlspecialchars($db_port); ?>">
            <input type="hidden" name="db_name" value="<?php echo htmlspecialchars($db_name); ?>">
            <input type="hidden" name="db_user" value="<?php echo htmlspecialchars($db_user); ?>">
            <input type="hidden" name="db_pass" value="<?php echo htmlspecialchars($db_pass); ?>">
            <input type="hidden" name="admin_user" value="<?php echo htmlspecialchars($admin_user); ?>">
            <input type="hidden" name="admin_pass" value="<?php echo htmlspecialchars($admin_pass); ?>">
            <input type="hidden" name="admin_confirm" value="<?php echo htmlspecialchars($admin_confirm); ?>">
            <input type="hidden" name="table_action" value="skip">
            <button type="submit" class="btn btn-secondary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" style="margin-right:6px"><polyline points="20 6 9 17 4 12"/></svg>
                跳过（保留现有数据，仅创建缺失的表）
            </button>
        </form>
    </div>

    <?php else: ?>
    <div class="install-card">
        <div class="steps">
            <div class="step <?php echo $step >= 1 ? 'active' : ''; ?>"></div>
            <div class="step <?php echo $step >= 2 ? 'active' : ''; ?>"></div>
        </div>

        <?php if ($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($step == 1): ?>
        <h2>第 1 步：环境检查</h2>
        <ul class="checks">
            <li>
                <span class="check-icon <?php echo $checks['php_version'] ? 'check-pass' : 'check-fail'; ?>">
                    <?php echo $checks['php_version'] ? '✓' : '✗'; ?>
                </span>
                PHP 版本 >= 7.4（当前 <?php echo PHP_VERSION; ?>）
            </li>
            <li>
                <span class="check-icon <?php echo $checks['pdo_mysql'] ? 'check-pass' : 'check-fail'; ?>">
                    <?php echo $checks['pdo_mysql'] ? '✓' : '✗'; ?>
                </span>
                PDO MySQL 扩展
            </li>
            <li>
                <span class="check-icon <?php echo $checks['json'] ? 'check-pass' : 'check-fail'; ?>">
                    <?php echo $checks['json'] ? '✓' : '✗'; ?>
                </span>
                JSON 扩展
            </li>
            <li>
                <span class="check-icon <?php echo $checks['mbstring'] ? 'check-pass' : 'check-fail'; ?>">
                    <?php echo $checks['mbstring'] ? '✓' : '✗'; ?>
                </span>
                MBString 扩展
            </li>
            <li>
                <span class="check-icon <?php echo $checks['curl'] ? 'check-pass' : 'check-fail'; ?>">
                    <?php echo $checks['curl'] ? '✓' : '✗'; ?>
                </span>
                cURL / allow_url_fopen（IP 归属地查询）
            </li>
            <li>
                <span class="check-icon <?php echo $checks['dir_writable'] ? 'check-pass' : 'check-fail'; ?>">
                    <?php echo $checks['dir_writable'] ? '✓' : '✗'; ?>
                </span>
                目录写入权限（<?php echo HYS_ROOT; ?>）
            </li>
        </ul>

        <div style="margin-top:24px;text-align:right">
            <?php if (!$checks['dir_writable']): ?>
            <div class="error-msg" style="margin-bottom:12px;text-align:left">
                <strong>目录写入权限未通过。</strong>请先为项目目录设置写入权限后再继续安装：<br>
                <code><?php echo HYS_ROOT; ?></code>
            </div>
            <button class="btn btn-primary" disabled style="width:auto;display:inline-flex">下一步 →（请先修复目录权限）</button>
            <?php else: ?>
            <a href="?step=2" class="btn btn-primary" style="text-decoration:none;width:auto;display:inline-flex" <?php echo !$all_ok ? 'onclick="return confirm(\'环境检查未完全通过，继续安装可能导致异常。确定继续？\')"' : ''; ?>>
                下一步 →
            </a>
            <?php endif; ?>
        </div>

        <?php else: ?>
        <h2>第 2 步：数据库连接 &amp; 管理员设置</h2>

        <form method="post" action="?step=2">
            <div class="section-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                数据库连接信息
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>数据库主机 *</label>
                    <input type="text" name="db_host" value="<?php echo htmlspecialchars($db_host ?: 'localhost'); ?>" required>
                </div>
                <div class="form-group" style="max-width:120px">
                    <label>端口</label>
                    <input type="text" name="db_port" value="<?php echo htmlspecialchars($db_port ?: '3306'); ?>">
                </div>
            </div>
            <div class="form-group">
                <label>数据库名 *</label>
                <input type="text" name="db_name" placeholder="huanyin_stats" value="<?php echo htmlspecialchars($db_name); ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>数据库用户名 *</label>
                    <input type="text" name="db_user" value="<?php echo htmlspecialchars($db_user); ?>" required>
                </div>
                <div class="form-group">
                    <label>数据库密码</label>
                    <input type="password" name="db_pass" value="<?php echo htmlspecialchars($db_pass); ?>">
                </div>
            </div>

            <div class="divider"></div>

            <div class="section-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                管理员账号
            </div>

            <div class="form-group">
                <label>管理员用户名 *</label>
                <input type="text" name="admin_user" placeholder="admin" value="<?php echo htmlspecialchars($admin_user); ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>管理员密码 *</label>
                    <input type="password" name="admin_pass" placeholder="至少6位" required minlength="6">
                </div>
                <div class="form-group">
                    <label>确认密码 *</label>
                    <input type="password" name="admin_confirm" placeholder="再次输入密码" required>
                </div>
            </div>

            <div class="warn-msg" style="margin-top:8px">
                <strong>安装说明</strong><br>
                点击「开始安装」后，填写的数据库连接信息和管理员账号会自动写入项目根目录的 config.php。
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top:12px">开始安装</button>
        </form>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
