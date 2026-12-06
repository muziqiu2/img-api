<?php
require_once dirname(__DIR__) . '/config.php';

if (IS_LOGGED_IN) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';
$csrfToken = generateCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $token = $_POST['csrf_token'] ?? '';
    
    if (isAccountLocked()) {
        $config = getUserConfig();
        $remainingTime = max(0, (($config['locked_until'] ?? 0) - time()) / 60);
        $error = "账户已临时锁定，请 " . number_format($remainingTime, 0) . " 分钟后再试";
    }
    elseif (!validateCsrfToken($token)) {
        $error = "安全验证失败，请刷新页面重试";
    }
    elseif (empty($username) || empty($password)) {
        $error = "用户名和密码不能为空";
        recordLoginAttempt(false);
    }
    elseif ($username !== getCurrentUsername()) {
        $error = "用户名或密码不正确";
        recordLoginAttempt(false);
    }
    elseif (!verifyPassword($password)) {
        $remaining = getRemainingAttempts();
        $error = "用户名或密码不正确";
        if ($remaining > 0) {
            $error .= "，还剩 $remaining 次尝试机会";
        }
        recordLoginAttempt(false);
    }
    else {
        recordLoginAttempt(true);
        // 防会话固定：登录成功后更换会话 ID，丢弃登录前的旧会话
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_login_time'] = time();
        $_SESSION['admin_username'] = $username;
        
        logAdminAction("用户登录成功");
        header('Location: dashboard.php');
        exit;
    }
}

$lockMessage = '';
if (isAccountLocked()) {
    $config = getUserConfig();
    $remainingTime = max(0, (($config['locked_until'] ?? 0) - time()) / 60);
    $lockMessage = "账户已临时锁定，请 " . number_format($remainingTime, 0) . " 分钟后再试";
}
$disabled = isAccountLocked();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>魔法师API - 登录</title>
    <link rel="icon" type="image/svg+xml" href="../public/favicon.svg?v=<?php echo APP_VERSION; ?>">
    <link rel="stylesheet" href="../public/css/all.min.css?v=<?php echo APP_VERSION; ?>">
    <link rel="stylesheet" href="../public/css/admin.tw.css?v=<?php echo APP_VERSION; ?>">
</head>
<body class="app-login">
<div class="app-login-shell">

    <aside class="app-login-hero" aria-hidden="true">
        <div class="app-login-grid"></div>
        <div class="app-login-glow app-login-glow-a"></div>
        <div class="app-login-glow app-login-glow-b"></div>

        <div class="app-login-hero-inner">
            <div class="app-login-logo">
                <i class="fas fa-magic"></i>
            </div>
            <h1 class="app-login-hero-title">魔法师API</h1>
            <p class="app-login-hero-desc">随机图片接口服务 · 管理控制台</p>

            <ul class="app-login-feats">
                <li>
                    <span class="feat-icon"><i class="fas fa-bolt"></i></span>
                    <span class="feat-text">
                        <strong>开箱即用</strong>
                        <em>纯 PHP + SQLite，零外部依赖</em>
                    </span>
                </li>
                <li>
                    <span class="feat-icon"><i class="fas fa-shield-halved"></i></span>
                    <span class="feat-text">
                        <strong>安全可控</strong>
                        <em>CSRF 校验 · 登录限流 · 会话隔离</em>
                    </span>
                </li>
                <li>
                    <span class="feat-icon"><i class="fas fa-chart-line"></i></span>
                    <span class="feat-text">
                        <strong>数据自持</strong>
                        <em>调用统计与图片清单全部本地存储</em>
                    </span>
                </li>
            </ul>

            <div class="app-login-status">
                <span class="status-dot"></span>
                <span class="status-text">服务运行中</span>
                <span class="status-ver">v<?php echo APP_VERSION; ?></span>
            </div>
        </div>
    </aside>

    <section class="app-login-panel<?php echo ($error || $lockMessage) ? ' is-shake' : ''; ?>">
        <div class="app-login-panel-inner">

            <div class="app-login-mobile-brand">
                <span class="app-login-mobile-logo"><i class="fas fa-magic"></i></span>
                <span>魔法师API</span>
            </div>

            <header class="app-login-head">
                <h2>管理员登录</h2>
                <p>请输入账号信息以进入控制台</p>
            </header>

            <?php if ($lockMessage): ?>
            <div class="alert alert-warning" role="alert">
                <i class="icon fas fa-exclamation-triangle"></i>
                <span><?php echo htmlspecialchars($lockMessage); ?></span>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <i class="icon fas fa-ban"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>

            <form method="post" class="app-login-form" id="loginForm">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                <div class="app-field">
                    <label class="app-field-label" for="username">用户名</label>
                    <div class="app-field-box">
                        <i class="app-field-icon fas fa-user" aria-hidden="true"></i>
                        <input type="text" class="app-field-input" id="username" name="username"
                               placeholder="请输入用户名" autocomplete="username" required
                               value="<?php echo htmlspecialchars($username, ENT_QUOTES); ?>"
                               <?php echo $disabled ? 'disabled' : ''; ?>>
                    </div>
                </div>

                <div class="app-field">
                    <label class="app-field-label" for="password">密码</label>
                    <div class="app-field-box">
                        <i class="app-field-icon fas fa-lock" aria-hidden="true"></i>
                        <input type="password" class="app-field-input" id="password" name="password"
                               placeholder="请输入密码" autocomplete="current-password" required
                               <?php echo $disabled ? 'disabled' : ''; ?>>
                        <button type="button" class="app-field-eye" id="togglePassword"
                                aria-label="显示密码" aria-pressed="false" tabindex="-1">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" name="login" class="app-login-submit" id="loginSubmit" <?php echo $disabled ? 'disabled' : ''; ?>>
                    <span class="submit-label">
                        <i class="fas fa-sign-in-alt" aria-hidden="true"></i>
                        登录
                    </span>
                    <span class="submit-loading">
                        <i class="app-spinner" aria-hidden="true"></i>
                        正在登录…
                    </span>
                </button>
            </form>

            <p class="app-login-note">
                <i class="fas fa-circle-info" aria-hidden="true"></i>
                首次使用请查阅项目说明文档配置管理员账号
            </p>
        </div>
    </section>
</div>

<script>
(function () {
    var form = document.getElementById('loginForm');
    var pwd = document.getElementById('password');
    var toggle = document.getElementById('togglePassword');
    var submit = document.getElementById('loginSubmit');

    /* 密码显隐 */
    if (toggle && pwd) {
        toggle.addEventListener('click', function () {
            var show = pwd.type === 'password';
            pwd.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            toggle.setAttribute('aria-label', show ? '隐藏密码' : '显示密码');
            toggle.classList.toggle('is-on', show);
            var icon = toggle.querySelector('i');
            if (icon) {
                icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
            }
            pwd.focus();
        });
    }

    /* 错误提示抖动一次（面板级，避免与卡片入场动画互相打断） */
    var panel = document.querySelector('.app-login-panel');
    if (panel && panel.classList.contains('is-shake')) {
        setTimeout(function () { panel.classList.remove('is-shake'); }, 700);
    }

    /* 提交态：只切换视觉状态，绝不能 disabled 按钮
       按钮带 name="login"，一旦 disabled 就不会随表单提交，
       后端 isset($_POST['login']) 为假 → 登录逻辑整段跳过 → 停在登录页 */
    if (form && submit) {
        form.addEventListener('submit', function (e) {
            if (form.getAttribute('data-submitting') === '1') {
                e.preventDefault();
                return;
            }
            form.setAttribute('data-submitting', '1');
            submit.classList.add('is-loading');
            form.classList.add('is-submitting');
        });
    }
})();
</script>
</body>
</html>
