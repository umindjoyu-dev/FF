<?php
require_once 'common.php';
require_once 'db_config.php';

$user = require_admin();

$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM users');
$stmt->execute();
$totalsResult = $stmt->get_result();
$total = $totalsResult ? intval($totalsResult->fetch_assoc()['total']) : 0;

$stmt = $conn->prepare(
    "SELECT COUNT(DISTINCT u.id) AS vip_count
     FROM users u
     LEFT JOIN memberships m ON u.id = m.user_id
         AND m.started_at = (
             SELECT MAX(started_at)
             FROM memberships
             WHERE user_id = u.id
         )
     WHERE m.tier = 'vip'"
);
$stmt->execute();
$vipResult = $stmt->get_result();
$vipCount = $vipResult ? intval($vipResult->fetch_assoc()['vip_count']) : 0;

$stmt = $conn->prepare("SELECT COUNT(*) AS failed_login_count FROM activity_logs WHERE action = 'Failed login attempt'");
$stmt->execute();
$failedResult = $stmt->get_result();
$failedLoginCount = $failedResult ? intval($failedResult->fetch_assoc()['failed_login_count']) : 0;

$stmt = $conn->prepare("SELECT COUNT(*) AS login_count FROM activity_logs WHERE action = 'User logged in'");
$stmt->execute();
$loginResult = $stmt->get_result();
$loginCount = $loginResult ? intval($loginResult->fetch_assoc()['login_count']) : 0;

$stmt = $conn->prepare("SELECT COUNT(*) AS promotion_count FROM activity_logs WHERE action = 'Promoted to VIP'");
$stmt->execute();
$promotionResult = $stmt->get_result();
$promotionCount = $promotionResult ? intval($promotionResult->fetch_assoc()['promotion_count']) : 0;

$stmt = $conn->prepare("SELECT COUNT(*) AS demotion_count FROM activity_logs WHERE action = 'Demoted to normal'");
$stmt->execute();
$demotionResult = $stmt->get_result();
$demotionCount = $demotionResult ? intval($demotionResult->fetch_assoc()['demotion_count']) : 0;

$stmt = $conn->prepare(
    "SELECT al.action, al.ip_address, al.created_at, u.full_name
     FROM activity_logs al
     LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC
     LIMIT 10"
);
$stmt->execute();
$activityLogs = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>System Reports - Kinetic Command</title>
  <script src="tailwind-config.js"></script>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body class="bg-surface text-on_surface min-h-screen flex flex-col">
  <?php render_site_nav('reports'); ?>
  <main class="flex-1 max-w-6xl mx-auto p-6 md:px-10">
    <section class="mb-8">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
          <h1 class="text-4xl font-headline font-black uppercase tracking-tight">تقارير النظام</h1>
          <p class="text-sm text-on_surface/70 mt-2">لوحة مراقبة إحصائيات الحسابات والأحداث الإدارية.</p>
        </div>
        <a href="dashboard.php" class="px-5 py-3 bg-primary text-bg-main uppercase tracking-widest text-sm font-bold">العودة للوحة التحكم</a>
      </div>
    </section>

    <section class="grid gap-6 md:grid-cols-3 mb-8">
      <article class="bg-surface-container-low p-6 rounded-2xl border border-outline-variant/20 shadow-sm">
        <p class="text-xs uppercase tracking-widest text-on_surface/50">إجمالي المستخدمين</p>
        <p class="mt-4 text-3xl font-headline font-bold"><?= $total ?></p>
      </article>
      <article class="bg-surface-container-low p-6 rounded-2xl border border-outline-variant/20 shadow-sm">
        <p class="text-xs uppercase tracking-widest text-on_surface/50">أعضاء VIP</p>
        <p class="mt-4 text-3xl font-headline font-bold"><?= $vipCount ?></p>
      </article>
      <article class="bg-surface-container-low p-6 rounded-2xl border border-outline-variant/20 shadow-sm">
        <p class="text-xs uppercase tracking-widest text-on_surface/50">محاولات تسجيل دخول فاشلة</p>
        <p class="mt-4 text-3xl font-headline font-bold"><?= $failedLoginCount ?></p>
      </article>
    </section>

    <section class="grid gap-6 md:grid-cols-3 mb-8">
      <article class="bg-surface-container-low p-6 rounded-2xl border border-outline-variant/20 shadow-sm">
        <p class="text-xs uppercase tracking-widest text-on_surface/50">تسجيلات الدخول الناجحة</p>
        <p class="mt-4 text-3xl font-headline font-bold"><?= $loginCount ?></p>
      </article>
      <article class="bg-surface-container-low p-6 rounded-2xl border border-outline-variant/20 shadow-sm">
        <p class="text-xs uppercase tracking-widest text-on_surface/50">الترقيات إلى VIP</p>
        <p class="mt-4 text-3xl font-headline font-bold"><?= $promotionCount ?></p>
      </article>
      <article class="bg-surface-container-low p-6 rounded-2xl border border-outline-variant/20 shadow-sm">
        <p class="text-xs uppercase tracking-widest text-on_surface/50">التخفيضات إلى عادي</p>
        <p class="mt-4 text-3xl font-headline font-bold"><?= $demotionCount ?></p>
      </article>
    </section>

    <section class="bg-surface-container-low p-6 rounded-3xl border border-outline-variant/20 shadow-sm">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h2 class="text-2xl font-headline font-bold">سجل النشاط الأخير</h2>
          <p class="text-sm text-on_surface/70 mt-1">آخر 10 أحداث من نظام النشاط.</p>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="min-w-full text-start text-sm">
          <thead class="bg-surface/50 text-on_surface/70 uppercase tracking-widest text-xs">
            <tr>
              <th class="px-4 py-3">الوقت</th>
              <th class="px-4 py-3">المستخدم</th>
              <th class="px-4 py-3">الإجراء</th>
              <th class="px-4 py-3">IP</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($activityLogs && $activityLogs->num_rows > 0): ?>
              <?php while ($row = $activityLogs->fetch_assoc()): ?>
                <tr class="border-t border-outline-variant/10 hover:bg-surface-container-highest transition-colors">
                  <td class="px-4 py-3 text-on_surface/80"><?= htmlspecialchars($row['created_at'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="px-4 py-3 text-on_surface/80"><?= htmlspecialchars($row['full_name'] ?: 'غير معروف', ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="px-4 py-3 text-on_surface/80"><?= htmlspecialchars($row['action'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="px-4 py-3 text-on_surface/80"><?= htmlspecialchars($row['ip_address'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="px-4 py-6 text-center text-on_surface/70">لا توجد أحداث نشاط لعرضها.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
