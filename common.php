<?php
function init_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

function get_csrf_token(): string
{
    init_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token(?string $token): bool
{
    init_session();
    if (!is_string($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_input_field(): void
{
    $token = get_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function require_login(): array
{
    init_session();
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
    return $_SESSION['user'];
}

function require_admin(): array
{
    $user = require_login();
    if (($user['role'] ?? 'member') !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
    return $user;
}

function log_activity(int $userId, string $action): void
{
    init_session();
    global $conn;
    if (!isset($conn) || !($conn instanceof mysqli)) {
        return;
    }

    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, ip_address) VALUES (?, ?, ?)");
    if (!$stmt) {
        return;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt->bind_param('iss', $userId, $action, $ip);
    $stmt->execute();
}

function render_site_nav(string $activePage = 'home'): void
{
    init_session();
    $user = $_SESSION['user'] ?? null;
    $isAdmin = ($user['role'] ?? 'member') === 'admin';

    $navLinks = [
        ['href' => 'index.php', 'label' => 'الرئيسية', 'id' => 'home'],
        ['href' => 'roster.php', 'label' => 'قائمة الأعضاء', 'id' => 'roster'],
    ];

    $memberLinks = [];
    if ($user) {
        $memberLinks[] = ['href' => 'profile.php', 'label' => 'ملفي', 'id' => 'profile'];
        $memberLinks[] = ['href' => 'dashboard.php', 'label' => 'لوحة التحكم', 'id' => 'dashboard'];
    }

    $adminLinks = [];
    if ($isAdmin) {
        $adminLinks[] = ['href' => 'membership.php', 'label' => 'إدارة الأعضاء', 'id' => 'membership'];
        $adminLinks[] = ['href' => 'reports.php', 'label' => 'تقارير النظام', 'id' => 'reports'];
    }

    echo '<nav class="fixed top-0 w-full z-50 bg-bg-main/80 backdrop-blur-md border-b border-border-color">';
    echo '<div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">';
    echo '<a href="index.php" class="font-headline font-bold text-2xl text-primary tracking-tighter">KINETIC</a>';

    echo '<div class="hidden md:flex gap-8">';
    foreach ($navLinks as $link) {
        $activeClass = ($activePage === $link['id']) ? 'text-primary' : 'text-text-muted hover:text-text-main';
        echo '<a href="' . htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') . '" class="text-sm font-medium transition-colors ' . $activeClass . '">' . htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') . '</a>';
    }

    if ($user) {
        foreach ($memberLinks as $link) {
            $activeClass = ($activePage === $link['id']) ? 'text-primary' : 'text-text-muted hover:text-text-main';
            echo '<a href="' . htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') . '" class="text-sm font-medium transition-colors ' . $activeClass . '">' . htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') . '</a>';
        }
    }

    if ($isAdmin) {
        foreach ($adminLinks as $link) {
            $activeClass = ($activePage === $link['id']) ? 'text-primary' : 'text-text-muted hover:text-text-main';
            echo '<a href="' . htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') . '" class="text-sm font-medium transition-colors ' . $activeClass . '">' . htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') . '</a>';
        }
    }

    echo '</div>';

    echo '<div class="flex items-center gap-4">';
    if ($user) {
        if (($user['tier'] ?? '') === 'vip') {
            echo '<span class="text-[10px] bg-primary/20 text-primary border border-primary/30 px-2 py-1 rounded">VIP MEMBER</span>';
        }
        echo '<a href="dashboard.php" class="text-sm text-text-main hover:underline">لوحة التحكم</a>';
        echo '<a href="logout.php" class="p-2 text-text-muted hover:text-red-500"><span class="material-symbols-outlined">logout</span></a>';
    } else {
        echo '<a href="login.php" class="text-sm font-medium text-text-main">دخول</a>';
        echo '<a href="register.php" class="bg-primary text-bg-main px-4 py-2 text-sm font-bold btn-animate shadow-lg shadow-primary/20">انضم إلينا</a>';
    }
    echo '</div>';
    echo '</div></nav>';
    echo '<div class="h-16"></div>';
}
