<?php
require_once 'common.php';
require_once 'db_config.php';

$user = require_login();
$isAdmin = ($user['role'] ?? 'member') === 'admin';

$stmt = $conn->prepare('SELECT COUNT(*) as total FROM users');
$stmt->execute();
$totalResult = $stmt->get_result();
$total = $totalResult ? $totalResult->fetch_assoc()['total'] : 0;

$stmt = $conn->prepare(
    "SELECT COUNT(DISTINCT u.id) as vip_count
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
$vipCount = $vipResult ? $vipResult->fetch_assoc()['vip_count'] : 0;

$stmt = $conn->prepare(
    "SELECT u.*, COALESCE(
         CASE
           WHEN m.tier = 'vip' AND (m.expires_at IS NULL OR m.expires_at > NOW()) THEN 'vip'
           WHEN m.tier = 'vip' AND m.expires_at <= NOW() THEN 'normal'
           ELSE m.tier
         END,
         'normal'
       ) AS tier
     FROM users u
     LEFT JOIN memberships m ON u.id = m.user_id
         AND m.started_at = (
             SELECT MAX(started_at)
             FROM memberships
             WHERE user_id = u.id
         )
     ORDER BY u.created_at DESC
     LIMIT 20"
);
$stmt->execute();
$users = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard - Kinetic Command</title>
  <script src="tailwind-config.js"></script>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body class="bg-surface text-on_surface min-h-screen flex">
  <nav class="hidden md:flex flex-col w-64 bg-surface-container-low border-r border-outline-variant/20 p-6 gap-6">
    <div>
      <h1 class="text-xl font-headline font-bold text-primary uppercase tracking-tight">COMMAND_CENTER</h1>
      <p class="text-xs text-on_surface/60 mt-2">V2.0.48_STABLE</p>
    </div>
    <div class="space-y-2">
      <a class="block px-4 py-3 text-secondary bg-surface-container-highest uppercase tracking-widest text-sm" href="dashboard.php">MEMBERS</a>
      <a class="block px-4 py-3 text-outline hover:text-primary hover:bg-surface-container-highest uppercase tracking-widest text-sm" href="roster.php">ROSTER</a>
      <a class="block px-4 py-3 text-outline hover:text-primary hover:bg-surface-container-highest uppercase tracking-widest text-sm" href="index.php">HOME</a>
      <a class="block px-4 py-3 text-outline hover:text-primary hover:bg-surface-container-highest uppercase tracking-widest text-sm" href="logout.php">LOGOUT</a>
    </div>
    <button class="mt-auto w-full py-3 bg-primary text-on_surface uppercase tracking-widest">INITIATE_STRIKE</button>
  </nav>

  <main class="flex-1 overflow-y-auto p-6 md:p-10">
    <header class="mb-10 flex flex-col gap-4">
      <div class="flex flex-col gap-2">
        <h2 class="text-4xl font-headline font-black uppercase tracking-tight">إدارة الأعضاء</h2>
        <p class="text-sm text-on_surface/70">ROSTER_CONTROL_MATRIX // OVERVIEW OF ACTIVE PERSONNEL AND CLEARANCE LEVELS.</p>
      </div>
      <div class="flex flex-wrap gap-4">
        <div class="glass-card p-5 border border-outline-variant shadow-gold">
          <p class="text-xs uppercase tracking-widest text-text-muted">المستخدم الحالي</p>
          <p class="text-lg font-headline font-bold mt-2"><?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="glass-card p-5 border border-outline-variant shadow-gold">
          <p class="text-xs uppercase tracking-widest text-text-muted">إجمالي الأعضاء</p>
          <p class="text-3xl font-headline font-bold mt-2 text-primary"><?= intval($total) ?></p>
        </div>
        <div class="glass-card p-5 border border-outline-variant shadow-gold">
          <p class="text-xs uppercase tracking-widest text-text-muted">أعضاء VIP</p>
          <p class="text-3xl font-headline font-bold mt-2 text-secondary"><?= intval($vipCount) ?></p>
        </div>
      </div>
    </header>

    <div class="flex items-center justify-between mb-8 pb-4 border-b border-white/5">
      <div>
        <h1 class="text-2xl font-headline font-bold">مرحباً، <?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-text-muted text-xs uppercase tracking-widest">نظرة عامة على حالة الحساب</p>
      </div>
      <div class="flex gap-4">
        <?php if ($isAdmin): ?>
          <a href="reports.php" class="bg-secondary/10 text-secondary border border-secondary/20 px-4 py-2 text-xs font-bold flex items-center gap-2 hover:bg-secondary/20 transition">
            <span class="material-symbols-outlined text-sm">analytics</span>
            تقارير النظام
          </a>
        <?php endif; ?>
      </div>
    </div>

    <section class="bg-surface-container-low glass-card p-6 border border-outline-variant">
      <div class="grid grid-cols-12 gap-4 px-6 py-4 border-b border-outline-variant bg-surface/50">
        <div class="col-span-4 md:col-span-3 text-xs uppercase text-on_surface/60 tracking-widest">الاسم</div>
        <div class="col-span-3 md:col-span-3 hidden md:block text-xs uppercase text-on_surface/60 tracking-widest">UID</div>
        <div class="col-span-3 md:col-span-3 text-xs uppercase text-on_surface/60 tracking-widest">الحالة</div>
        <div class="col-span-4 md:col-span-3 text-xs uppercase text-on_surface/60 tracking-widest text-left">الإجراء</div>
      </div>
      <div class="divide-y divide-outline-variant/10">
      <?php if ($users && $users->num_rows > 0): ?>
        <?php while ($row = $users->fetch_assoc()): ?>
          <div class="grid grid-cols-12 gap-4 px-6 py-5 hover:bg-surface-container-highest transition-colors duration-100 items-center">
            <div class="col-span-5 md:col-span-3">
              <h3 class="font-headline text-lg font-bold"><?= htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8') ?></h3>
              <p class="text-xs text-on_surface/50 md:hidden mt-1">UID: <?= htmlspecialchars($row['ff_id'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="col-span-3 hidden md:flex items-center text-sm text-on_surface/70">
              <?= htmlspecialchars($row['ff_id'], ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="col-span-3 md:col-span-3">
              <span class="inline-flex items-center px-2.5 py-1 <?= $row['tier'] === 'vip' ? 'bg-primary/10 text-primary border-primary/30' : 'bg-surface-container-highest text-on_surface/70 border-outline-variant/30' ?> text-xs uppercase tracking-widest border shadow-[0_0_8px_rgba(255,143,112,0.1)]">
                <?= $row['tier'] === 'vip' ? 'VIP' : 'عضو عادي' ?>
              </span>
            </div>
            <div class="col-span-4 md:col-span-3 flex justify-end gap-2">
              <a href="roster.php?q=<?= urlencode($row['full_name']) ?>" class="px-4 py-2 border border-outline/30 text-outline hover:bg-surface-container-high uppercase text-xs tracking-widest">عرض</a>
              <?php if (($user['role'] ?? 'member') === 'admin'): ?>
                <a href="membership.php?user_id=<?= intval($row['id']) ?>" class="px-4 py-2 border border-primary text-primary hover:bg-primary/10 uppercase text-xs tracking-widest">التحكم بالعضوية</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="p-6 text-on_surface/70 text-center">لا توجد بيانات مستخدمين لعرضها.</div>
      <?php endif; ?>
      </div>
    </section>
  </main>
</body>
</html>
