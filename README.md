---
AIGC:
    Label: "1"
    ContentProducer: 001191440300708461136T1XGW3
    ProduceID: 5b4c9dde9ebbdadedf0429da1dafeda9_68320f4285bd11f1a68c525400826444
    ReservedCode1: Q6DQmTGFlpAuY4PNafducoRM9pTBo4IF+O7olYuqnGE9c0JKKU0Em59/HBf243rP1zJ1ZalFHlc4iEKmesZHan+cATnmH1sz96nFZDkUtVRJjMLkSg5ccPcyTN/amwPfv2Aam35hcKLC1lbBUYG/rRD4zT2qwfslQlMlWM264xXsdk955anFQvjkN8M=
    ContentPropagator: 001191440300708461136T1XGW3
    PropagateID: 5b4c9dde9ebbdadedf0429da1dafeda9_68320f4285bd11f1a68c525400826444
    ReservedCode2: Q6DQmTGFlpAuY4PNafducoRM9pTBo4IF+O7olYuqnGE9c0JKKU0Em59/HBf243rP1zJ1ZalFHlc4iEKmesZHan+cATnmH1sz96nFZDkUtVRJjMLkSg5ccPcyTN/amwPfv2Aam35hcKLC1lbBUYG/rRD4zT2qwfslQlMlWM264xXsdk955anFQvjkN8M=
---

# 幻隐网站统计系统

**版本**：v1.0.0

独立部署的网站流量统计系统，支持多站点管理、实时数据采集、丰富的可视化图表、数据对比和数据导出。纯 PHP + MySQL 架构，无框架依赖，开箱即用。

## 功能特性

### 核心统计
- **PV / UV / IP 统计**：实时统计页面浏览量、独立访客和独立 IP
- **当前在线**：5 分钟内活跃用户数
- **访问量趋势**：多维度（PV/UV/IP）折线图，可按日期范围筛选
- **时段分布**：24 小时访问量柱状图
- **跳出率 / 新访客**：Session 级别分析

### 多维度分析
- **浏览器 / 操作系统 / 设备类型** 分布（饼图/环形图）
- **来源分析**：Referer TOP10 统计
- **来访页面排行**：TOP 15 页面访问量
- **地域分布**：基于 ip2region 的国家/省份/城市三级定位
- **Bot / 爬虫识别**：过滤常见爬虫流量

### 站点管理
- **多站点支持**：创建、编辑、删除跟踪站点，每个站点独立密钥
- **简易嵌入**：一行 `<script>` 标签即可集成到任意网站
- **站点搜索**：按名称或域名快速过滤
- **站点数据概览**：今日 PV/UV、总 PV/UV 卡片式展示

### 数据对比
- **站点对比**：选择两个站点进行核心指标横向对比（PV/UV/IP/停留时间/独立会话）
- **时间段对比**：同一站点不同时间段的纵向对比

### 数据管理
- **数据清理**：按日期范围删除统计数据（预览后确认，双重确认保护）
- **CSV 导出**：按日期范围导出，可直接用 Excel 打开

### 用户与权限
- **管理员面板**：查看所有用户及其站点，管理用户账号
- **站点数据隔离**：普通用户只能查看和管理自己的站点
- **密码修改**：Bcrypt 哈希存储，支持在线修改
- **头像设置**：自定义头像 URL

### 系统安全
- **CSRF 防护**：所有 POST 请求 Token 校验
- **XSS 防护**：输出转义（htmlspecialchars）
- **会话管理**：PHP 原生 Session 认证
- **权限校验**：管理员/普通用户双层鉴权，API 层站点所有权校验

### 激活机制
- **免费版**：每个用户可创建 **1 个站点**，基础统计（PV/UV/IP/在线人数/最近访问）
- **激活后**：解锁无限站点 + 全部高级功能（浏览器分布、OS 分布、设备分析、地域分布、数据对比、数据管理、导出等）

## 技术栈

| 类别 | 技术 |
|---|---|
| 后端语言 | PHP >= 7.4 |
| 数据库 | MySQL 5.7+ / MariaDB |
| 前端 | 原生 HTML/CSS/JS，Chart.js 图表库 |
| IP 定位 | ip2region v2 xdb |
| 密码加密 | Bcrypt（`PASSWORD_BCRYPT`） |
| 架构模式 | 单入口路由 + MVC 分层 |

## 安装步骤

### 环境要求

- PHP >= 7.4
- PDO MySQL 扩展
- JSON 扩展
- MBString 扩展
- cURL 扩展 或 `allow_url_fopen`（IP 归属地查询）
- 项目根目录可写权限

### 安装流程

1. 将项目文件上传到 Web 服务器目录

2. 访问 `install.php`，自动进入安装向导

3. **第 1 步 — 环境检查**：自动检测 PHP 版本和必需扩展，确认目录写入权限

4. **第 2 步 — 数据库连接 & 管理员设置**：
   - 填写数据库主机、端口、数据库名、用户名和密码
   - 设置管理员账号和密码（至少 6 位）
   - 点击「开始安装」，系统自动创建数据表并写入配置文件

5. 安装完成后，系统自动生成 `install.lock` 防止重复安装

### 配置文件

安装向导会自动将数据库连接信息和管理员账号写入 `config.php`，无需手动编辑。

如需手动配置，可参考以下常量：

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'huanyin_stats');
define('DB_USER', 'root');
define('DB_PASS', '');
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'your_password_hash');
```

## 目录结构

```
├── index.php                  # 入口文件 / 路由分发
├── install.php                # 安装向导
├── config.php                 # 数据库配置（安装时自动生成）
├── install.lock               # 安装锁文件
├── api/
│   ├── ajax.php               # AJAX API 接口（数据查询/站点管理/激活/导出）
│   ├── track.php              # 旧版统计追踪接口
│   └── track-script.php       # 新版统计追踪脚本（JS）
├── assets/
│   ├── css/
│   │   └── style.css          # 全局样式
│   ├── js/
│   │   ├── app.js             # 前端公共组件（API 封装/Toast/Modal/图表）
│   │   └── tracker.js         # 客户端追踪脚本
│   └── icon.png               # 系统图标
├── includes/
│   ├── auth.php               # 用户认证与权限管理
│   ├── db.php                 # 数据库 PDO 封装（单例）
│   ├── functions.php          # 通用函数（激活检测/CSRF/IP定位/自动迁移）
│   ├── Site.php               # 站点管理业务逻辑
│   ├── Stats.php              # 统计查询业务逻辑
│   ├── Ip2Region.php          # ip2region 查询封装
│   └── ip2region.xdb          # IP 归属地数据库
└── pages/
    ├── _header.php            # 全局页头模板
    ├── _footer.php            # 全局页脚模板
    ├── login.php              # 登录页
    ├── register.php           # 注册页
    ├── dashboard.php          # 仪表盘（总览面板）
    ├── sites.php              # 站点管理
    ├── site-stats.php         # 单个站点统计详情
    ├── compare.php            # 数据对比（站点对比 + 时间段对比）
    ├── data-manage.php        # 数据管理（清理 + 导出）
    ├── settings.php           # 个人设置（密码/头像）
    ├── activate.php           # 系统激活
    ├── admin.php              # 管理员面板
    └── about.php              # 关于页面
```

## 使用说明

### 1. 创建站点

登录后进入「站点管理」，点击「创建站点」，填写网站名称和域名，系统自动生成唯一站点密钥（`site_key`）。

### 2. 嵌入追踪代码

在站点卡片上点击「代码」按钮，复制生成的 `<script>` 标签，粘贴到目标网站的 `</head>` 标签之前：

```html
<script>
window._hys = window._hys || [];
(function() {
  var el = document.createElement('script');
  el.async = true;
  el.src = 'https://your-domain.com/api/track-script.php?key=YOUR_SITE_KEY';
  document.head.appendChild(el);
})();
</script>
```

### 3. 查看数据

- **仪表盘**：全局数据总览，含今日概览、趋势图、站点排行、来源分析
- **站点详情**：点击站点卡片进入，查看单个站点的完整统计（含地域分布、浏览器/OS 饼图、页面排行等）

### 4. 数据对比

激活后进入「数据对比」页面：
- **站点对比**：选择两个站点进行 PV/UV/IP 等指标横向对比
- **时间段对比**：选择同一站点的不同时间段纵向对比

### 5. 数据导出

激活后进入「数据管理」，选择日期范围，点击「导出 CSV」即可下载统计数据。

## 激活机制

| 对比项 | 免费版 | 激活版 |
|---|---|---|
| 站点数量 | 1 个 | 无限制 |
| PV/UV/IP 统计 | ✓ | ✓ |
| 当前在线 | ✓ | ✓ |
| 最近访问 | ✓ | ✓ |
| 浏览器 / OS / 设备分析 | ✗ | ✓ |
| 地域分布 | ✗ | ✓ |
| 来源分析 | ✗ | ✓ |
| 页面排行 | ✗ | ✓ |
| 时段分布 | ✗ | ✓ |
| 站点对比 | ✗ | ✓ |
| 时间段对比 | ✗ | ✓ |
| 数据清理 / 导出 | ✗ | ✓ |

激活流程：
1. 进入「激活」页面
2. 输入激活码
3. 激活码与域名绑定，激活后解锁全部功能

## 开源协议

本项目基于 [MIT License](https://opensource.org/licenses/MIT) 开源协议。

---

**项目名称**：幻隐网站统计系统 (Huanyin Website Stats)
*（内容由AI生成，仅供参考）*
