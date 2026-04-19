<?php
require_once 'common.php';
require_once 'db_config.php';

$user = require_admin();

$error = '';
$success = '';
$message = '';
$userId = intval($_GET['user_id'] ?? 0);

if ($userId <= 0) {
    header('Location: dashboard.php');
    exit;
}

$query = "SELECT u.id, u.full_name, u.ff_id, u.status,
           COALESCE(
             CASE
               WHEN m.tier = 'vip' AND (m.expires_at IS NULL OR m.expires_at > NOW()) THEN 'vip'
               WHEN m.tier = 'vip' AND m.expires_at <= NOW() THEN 'normal'
               ELSE m.tier
             END,
             'normal'
           ) AS tier,
           m.expires_at
          FROM users u
          LEFT JOIN memberships m ON u.id = m.user_id
              AND m.started_at = (
                  SELECT MAX(started_at)
                  FROM memberships
                  WHERE user_id = u.id
              )
          WHERE u.id = ?
          LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $error = 'المستخدم غير موجود.';
    $user = null;
} else {
    $user = $result->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'الطلب غير صالح. حاول مرة أخرى.';
    }

    $action = $_POST['action'] ?? '';
    $allowed = ['promote', 'demote'];

    if ($error === '' && !in_array($action, $allowed, true)) {
        $error = 'إجراء غير صالح.';
    } else {
        $newTier = $action === 'promote' ? 'vip' : 'normal';

        if ($user['tier'] === $newTier) {
            $message = $newTier === 'vip'
                ? 'المستخدم بالفعل عضو VIP.'
                : 'المستخدم بالفعل عضو عادي.';
        } else {
            if ($newTier === 'vip') {
                $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
                $insert = $conn->prepare("INSERT INTO memberships (user_id, tier, expires_at) VALUES (?, ?, ?)");
                $insert->bind_param('iss', $userId, $newTier, $expiresAt);
            } else {
                $insert = $conn->prepare("INSERT INTO memberships (user_id, tier, expires_at) VALUES (?, ?, NULL)");
                $insert->bind_param('is', $userId, $newTier);
            }
            if ($insert->execute()) {
                $success = $newTier === 'vip'
                    ? 'تم ترقية المستخدم إلى VIP بنجاح.'
                    : 'تم تخفيض المستخدم إلى عضوية عادية بنجاح.';

                log_activity($userId, $newTier === 'vip' ? 'Promoted to VIP' : 'Demoted to normal');
                $user['tier'] = $newTier;
            } else {
                $error = 'حدث خطأ أثناء تحديث العضوية. يرجى المحاولة مرة أخرى.';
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
  <title>Membership Control - Kinetic Command</title>
  <script src="tailwind-config.js"></script>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body class="bg-surface text-on_surface min-h-screen flex flex-col">
    <?php render_site_nav('membership'); ?>
  <main class="w-full max-w-3xl p-8 bg-surface-container-low ghost-border overflow-hidden mx-auto mt-6">
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-3xl font-headline font-black uppercase tracking-tight">Membership Control</h1>
        <p class="text-sm text-on_surface/60 mt-2">تحويل المستخدمين بين VIP وعضوية عادية.</p>
      </div>
      <a href="dashboard.php" class="px-4 py-3 border border-outline text-on_surface hover:text-primary hover:border-primary transition uppercase tracking-widest text-sm">رجوع للوحة التحكم</a>
    </div>

    <?php if ($error): ?>
      <div class="mb-6 p-4 bg-[#5c121e] text-[#ffb4b0] border border-[#ff716c]">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <?php if ($success || $message): ?>
      <div class="mb-6 p-4 bg-[#0b3e54] text-[#a8f7ff] border border-[#00e3fd]">
        <?= htmlspecialchars($success ?: $message, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <?php if ($user): ?>
      <section class="grid gap-6 md:grid-cols-[1.3fr_0.7fr]">
        <div class="bg-surface p-6 border border-outline-variant/20">
          <h2 class="text-xl font-headline font-bold mb-4">بيانات المستخدم</h2>
          <div class="space-y-3 text-sm text-on_surface/70">
            <div><strong>الاسم:</strong> <?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div><strong>UID:</strong> <?= htmlspecialchars($user['ff_id'], ENT_QUOTES, 'UTF-8') ?></div>
            <div><strong>الحالة:</strong> <?= htmlspecialchars($user['status'], ENT_QUOTES, 'UTF-8') ?></div>
            <div><strong>العضوية الحالية:</strong> <span class="font-bold text-secondary"><?= strtoupper(htmlspecialchars($user['tier'], ENT_QUOTES, 'UTF-8')) ?></span></div>
            <div><strong>انتهاء صلاحية VIP:</strong> <?= $user['expires_at'] ? htmlspecialchars($user['expires_at'], ENT_QUOTES, 'UTF-8') : 'غير محدد' ?></div>
          </div>
        </div>
        <div class="bg-surface p-6 border border-outline-variant/20">
          <h2 class="text-xl font-headline font-bold mb-4">الإجراء</h2>
          <form method="post" action="membership.php?user_id=<?= intval($user['id']) ?>" class="space-y-4">
            <?php csrf_input_field(); ?>
            <?php if ($user['tier'] === 'vip'): ?>
              <button type="submit" name="action" value="demote" class="w-full py-4 bg-surface-container-highest border border-outline text-on_surface uppercase tracking-widest">تحويل إلى عضوية عادية</button>
            <?php else: ?>
              <button type="submit" name="action" value="promote" class="w-full py-4 bg-primary text-on_surface uppercase tracking-widest">ترقية إلى VIP</button>
            <?php endif; ?>
          </form>
        </div>
      </section>
    <?php endif; ?>
  </main>
</body>
</html>
