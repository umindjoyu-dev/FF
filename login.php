<?php
require_once 'common.php';
init_session();
require_once 'db_config.php';
$error = '';
$success = '';
$oldFfId = '';

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success = 'تم إنشاء الحساب بنجاح. يمكنك الآن تسجيل الدخول.';
}

$maxAttempts = 5;
$lockoutDuration = 15 * 60; // 15 minutes
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}
if (!isset($_SESSION['login_locked_until'])) {
    $_SESSION['login_locked_until'] = 0;
}

if (time() < ($_SESSION['login_locked_until'] ?? 0)) {
    $remaining = intval(($_SESSION['login_locked_until'] - time()) / 60) + 1;
    $error = "عدد كبير من محاولات الدخول. حاول مرة أخرى بعد {$remaining} دقيقة.";
} elseif ($_SERVER["REQUEST_METHOD"] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'الطلب غير صالح. حاول مرة أخرى.';
    }

    $ff_id = trim($_POST['ff_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $oldFfId = htmlspecialchars($ff_id, ENT_QUOTES, 'UTF-8');

    if ($ff_id === '' || $password === '') {
        $error = 'يرجى إدخال الـ ID وكلمة المرور.';
    } elseif (!preg_match('/^[0-9]{6,15}$/', $ff_id)) {
        $error = 'الـ ID غير صالح. استخدم أرقاماً فقط.';
    } else {
        $sql = "SELECT * FROM users WHERE ff_id = ? AND status = 'active' LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $ff_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $passwordHash = $user['password_hash'] ?? '';

            if ($passwordHash === '' || !password_verify($password, $passwordHash)) {
                $error = 'بيانات الدخول غير صحيحة.';
                $_SESSION['login_attempts']++;
                if ($_SESSION['login_attempts'] >= $maxAttempts) {
                    $_SESSION['login_locked_until'] = time() + $lockoutDuration;
                    $error = 'تم حظر الدخول مؤقتاً بعد عدة محاولات فاشلة. حاول مرة أخرى بعد 15 دقيقة.';
                }
                log_activity(intval($user['id']), 'Failed login attempt');
            } else {
                $tierStmt = $conn->prepare(
                    "SELECT CASE
                        WHEN tier = 'vip' AND (expires_at IS NULL OR expires_at > NOW()) THEN 'vip'
                        WHEN tier = 'vip' AND expires_at <= NOW() THEN 'normal'
                        ELSE tier
                     END AS tier
                     FROM memberships
                     WHERE user_id = ?
                     ORDER BY started_at DESC
                     LIMIT 1"
                );
                $tierStmt->bind_param('i', $user['id']);
                $tierStmt->execute();
                $tierResult = $tierStmt->get_result();

                $user['tier'] = 'normal';
                if ($tierResult && $tierRow = $tierResult->fetch_assoc()) {
                    $user['tier'] = $tierRow['tier'] ?: 'normal';
                }

                session_regenerate_id(true);
                $_SESSION['user'] = $user;
                $_SESSION['login_attempts'] = 0;
                $_SESSION['login_locked_until'] = 0;
                log_activity(intval($user['id']), 'User logged in');
                header('Location: dashboard.php');
                exit;
            }
        } else {
            $error = 'بيانات الدخول غير صحيحة.';
            $_SESSION['login_attempts']++;
            if ($_SESSION['login_attempts'] >= $maxAttempts) {
                $_SESSION['login_locked_until'] = time() + $lockoutDuration;
                $error = 'تم حظر الدخول مؤقتاً بعد عدة محاولات فاشلة. حاول مرة أخرى بعد 15 دقيقة.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login - Kinetic Command</title>
  <script src="tailwind-config.js"></script>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body class="bg-surface text-on_surface min-h-screen flex flex-col">
  <?php render_site_nav('login'); ?>
  <main class="relative w-full max-w-md mx-auto p-8 bg-surface-container-low ghost-border overflow-hidden">
    <div class="absolute top-0 left-0 w-full h-[2px] bg-surface-bright"></div>
    <div class="text-center mb-10">
      <span class="material-symbols-outlined text-primary text-6xl block mb-4">local_fire_department</span>
      <h1 class="text-3xl font-headline font-black uppercase tracking-tight">مرحباً بك في مجتمع فري فاير</h1>
      <p class="mt-2 text-sm text-secondary uppercase tracking-widest">TACTICAL COMMAND INITIATED</p>
    </div>
    <?php if ($success): ?>
      <div class="mb-4 p-4 bg-[#0b3e54] text-[#a8f7ff] border border-[#00e3fd]">
        <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="mb-6 p-4 bg-[#5c121e] text-[#ffb4b0] border border-[#ff716c]">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>
    <form method="post" action="login.php" class="space-y-8">
      <?php csrf_input_field(); ?>
      <div class="space-y-1">
        <label class="text-xs uppercase tracking-wider text-on_surface/60 block" for="ff_id">ID الخاص بك</label>
        <input id="ff_id" name="ff_id" type="text" placeholder="أدخل ID" value="<?= $oldFfId ?>" class="w-full bg-transparent border-0 border-b border-outline text-on_surface focus:border-secondary focus:ring-0 px-0 py-2 text-base" required />
      </div>
      <div class="space-y-1">
        <label class="text-xs uppercase tracking-wider text-on_surface/60 block" for="password">كلمة المرور</label>
        <input id="password" name="password" type="password" placeholder="أدخل كلمة المرور" class="w-full bg-transparent border-0 border-b border-outline text-on_surface focus:border-secondary focus:ring-0 px-0 py-2 text-base" required />
      </div>
      <button type="submit" class="w-full bg-gradient-to-tr from-primary to-primary-container text-on_surface font-headline font-bold text-lg py-4 uppercase tracking-widest border border-primary-fixed glow-primary hover:bg-primary-container transition">دخول</button>
    </form>
    <p class="mt-8 text-center text-sm text-on_surface/60">ليس لديك حساب؟ <a href="register.php" class="text-secondary hover:text-primary transition">سجل الآن</a></p>
    <div class="absolute bottom-4 right-4 w-2 h-2 bg-primary"></div>
  </main>
</body>
</html>
