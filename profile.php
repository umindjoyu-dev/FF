<?php
require_once 'common.php';
require_once 'db_config.php';

$user = require_login();

$stmt = $conn->prepare(
    "SELECT COALESCE(
         CASE
           WHEN m.tier = 'vip' AND (m.expires_at IS NULL OR m.expires_at > NOW()) THEN 'vip'
           WHEN m.tier = 'vip' AND m.expires_at <= NOW() THEN 'normal'
           ELSE m.tier
         END,
         'normal'
       ) AS tier,
       m.expires_at
     FROM memberships m
     WHERE m.user_id = ?
     ORDER BY m.started_at DESC
     LIMIT 1"
);
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$membership = ['tier' => 'normal', 'expires_at' => null];
if ($result && $row = $result->fetch_assoc()) {
    $membership = [
        'tier' => $row['tier'] ?: 'normal',
        'expires_at' => $row['expires_at'],
    ];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ملفي - Kinetic Command</title>
  <script src="tailwind-config.js"></script>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body class="bg-surface text-on_surface min-h-screen flex flex-col">
  <?php render_site_nav('profile'); ?>
  <main class="flex-1 max-w-5xl mx-auto p-6 md:px-10">
    <section class="bg-surface-container-low ghost-border p-8 rounded-xl shadow-[0_0_24px_rgba(0,0,0,0.2)] border border-outline-variant/20">
      <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
        <div>
          <h1 class="text-3xl font-headline font-bold uppercase tracking-tight">مرحباً، <?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></h1>
          <p class="text-sm text-on_surface/70 mt-2">هذه صفحة حسابك الشخصي، حيث تظهر بيانات العضوية الحالية وسجل الحالة.</p>
        </div>
        <div class="space-y-2 text-right">
          <p class="text-xs uppercase tracking-widest text-on_surface/50">حالة الحساب</p>
          <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-outline text-xs uppercase tracking-widest <?= $membership['tier'] === 'vip' ? 'bg-primary/10 text-primary border-primary/30' : 'bg-surface-container-highest text-on_surface/70 border-outline-variant/30' ?>">
            <?= $membership['tier'] === 'vip' ? 'VIP MEMBER' : 'عضو عادي' ?>
          </span>
        </div>
      </div>

      <div class="mt-10 grid gap-6 md:grid-cols-3">
        <div class="bg-surface p-5 rounded-xl border border-outline-variant/10">
          <p class="text-xs uppercase tracking-widest text-on_surface/50">الاسم الكامل</p>
          <p class="mt-3 text-lg font-headline font-bold"><?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="bg-surface p-5 rounded-xl border border-outline-variant/10">
          <p class="text-xs uppercase tracking-widest text-on_surface/50">Free Fire ID</p>
          <p class="mt-3 text-lg font-headline font-bold"><?= htmlspecialchars($user['ff_id'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="bg-surface p-5 rounded-xl border border-outline-variant/10">
          <p class="text-xs uppercase tracking-widest text-on_surface/50">الدور</p>
          <p class="mt-3 text-lg font-headline font-bold"><?= htmlspecialchars($user['role'] ?? 'member', ENT_QUOTES, 'UTF-8') ?></p>
        </div>
      </div>

      <div class="mt-8 bg-surface p-6 rounded-xl border border-outline-variant/10">
        <h2 class="text-xl font-headline font-bold mb-4">تفاصيل العضوية</h2>
        <div class="space-y-3 text-sm text-on_surface/70">
          <div><strong>نوع العضوية:</strong> <?= htmlspecialchars(strtoupper($membership['tier']), ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>حالة المستخدم:</strong> <?= htmlspecialchars($user['status'] ?? 'active', ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>تاريخ الإنشاء:</strong> <?= htmlspecialchars($user['created_at'] ?? 'غير متوفر', ENT_QUOTES, 'UTF-8') ?></div>
          <div><strong>انتهاء صلاحية VIP:</strong> <?= $membership['expires_at'] ? htmlspecialchars($membership['expires_at'], ENT_QUOTES, 'UTF-8') : 'غير محدد' ?></div>
        </div>
      </div>

      <div class="mt-8 flex flex-wrap gap-3">
        <a href="dashboard.php" class="px-5 py-3 bg-primary text-on_surface uppercase tracking-widest text-sm">العودة للوحة التحكم</a>
        <a href="logout.php" class="px-5 py-3 border border-outline text-on_surface uppercase tracking-widest text-sm hover:border-red-500 hover:text-red-400">تسجيل الخروج</a>
      </div>
    </section>
  </main>
</body>
</html>
