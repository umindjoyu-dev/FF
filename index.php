<?php
require_once 'common.php';
require_once 'db_config.php';

$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM users');
$stmt->execute();
$totalResult = $stmt->get_result();
$totalUsers = $totalResult ? intval($totalResult->fetch_assoc()['total']) : 0;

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
$vipUsers = $vipResult ? intval($vipResult->fetch_assoc()['vip_count']) : 0;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Free Fire Community Hub</title>
  <script src="tailwind-config.js"></script>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body class="bg-surface text-on_surface min-h-screen">
  <?php render_site_nav('home'); ?>
  <div class="min-h-screen flex flex-col">
    <header class="bg-surface-container-low border-b border-outline-variant/20 px-6 py-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
      <div>
        <h1 class="text-4xl font-headline font-black text-primary uppercase tracking-tight">KINETIC COMMAND</h1>
        <p class="mt-2 text-sm text-on_surface/70">واجهة مجتمع فري فاير التكتيكية</p>
      </div>
    </header>

    <main class="relative flex-1">
      <div class="hero-hero">
        <div class="hero-overlay"></div>
        <section class="relative hero-content min-h-screen flex items-center px-6 py-10">
          <div class="max-w-6xl mx-auto grid gap-8 lg:grid-cols-[1.2fr_0.8fr] items-center">
            <div>
              <p class="text-secondary font-bold uppercase tracking-widest mb-4">TACTICAL COMMAND INITIATED</p>
              <h2 class="text-5xl md:text-6xl font-headline font-black uppercase tracking-tight leading-tight text-gradient-gold">مرحباً بك في مجتمع Free Fire</h2>
              <p class="mt-6 text-text-muted leading-relaxed max-w-xl">تصفح الأعضاء، سجّل دخولك، أنشئ حساباً جديداً أو اتجه نحو لوحة التحكم الخاصة بك. النظام مبني في أجواء مستقبلية داكنة مستوحاة من واجهات HUD التكتيكية.</p>
              <div class="mt-10 flex flex-wrap gap-4">
                <a href="login.php" class="inline-flex items-center justify-center px-6 py-3 btn-gold font-semibold uppercase tracking-widest btn-animate">دخول</a>
                <a href="roster.php" class="inline-flex items-center justify-center px-6 py-3 btn-outline uppercase tracking-widest btn-animate">عرض الأعضاء</a>
              </div>
            </div>
            <div class="hero-card p-6 lg:p-8 shadow-gold card-hover overflow-hidden">
              <div class="flex items-center justify-between mb-6">
                <div>
                  <p class="text-xs uppercase tracking-widest text-text-muted">OVERVIEW</p>
                  <h3 class="mt-2 text-2xl font-headline font-black">إحصائيات المجتمع</h3>
                </div>
                <span class="inline-flex items-center justify-center px-3 py-1 rounded-full bg-primary-container text-primary text-xs uppercase tracking-widest">VIP HUD</span>
              </div>
              <div class="grid gap-4">
                <div class="bg-surface-container-high p-5 rounded-3xl border border-outline-variant">
                  <p class="text-xs uppercase tracking-widest text-text-muted">أعضاء مسجلون</p>
                  <p class="mt-4 text-3xl font-headline font-black text-primary"><?= $totalUsers ?></p>
                </div>
                <div class="bg-surface-container-high p-5 rounded-3xl border border-outline-variant">
                  <p class="text-xs uppercase tracking-widest text-text-muted">أعضاء VIP</p>
                  <p class="mt-4 text-3xl font-headline font-black text-secondary"><?= $vipUsers ?></p>
                </div>
              </div>
              <div class="mt-8 img-zoom overflow-hidden rounded-3xl">
                <img src="assets/member-directory.jpg" alt="FF Community members" class="w-full h-auto object-cover" />
              </div>
            </div>
          </div>
        </section>
      </div>
    </main>
  </div>
</body>
</html>
