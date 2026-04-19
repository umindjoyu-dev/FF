<?php
require_once 'common.php';
init_session();
require_once 'db_config.php';
$search = trim($_GET['q'] ?? '');

$baseQuery = "SELECT u.*, COALESCE(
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
        )";

if ($search !== '') {
    $term = "%" . $search . "%";
    $stmt = $conn->prepare($baseQuery . " WHERE u.full_name LIKE ? OR u.ff_id LIKE ? ORDER BY u.created_at DESC");
    $stmt->bind_param('ss', $term, $term);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $stmt = $conn->prepare($baseQuery . " ORDER BY u.created_at DESC");
    $stmt->execute();
    $result = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Roster - Free Fire Community</title>
  <script src="tailwind-config.js"></script>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body class="bg-surface text-on_surface min-h-screen">
    <?php render_site_nav('roster'); ?>
  <header class="bg-surface-container-low border-b border-outline-variant/20 px-6 py-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
    <div>
      <h1 class="text-4xl font-headline font-black uppercase tracking-tight">Roster Datafeed</h1>
      <p class="mt-2 text-sm text-on_surface/70">Active operatives in sector.</p>
    </div>
    <form method="get" action="roster.php" class="flex flex-wrap gap-3 items-center">
      <input type="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="بحث باسم العضو أو ID" class="bg-surface border border-outline px-4 py-2 text-on_surface focus:border-secondary focus:outline-none" />
      <button type="submit" class="px-4 py-2 bg-primary text-on_surface uppercase tracking-widest">بحث</button>
      <a href="roster.php" class="px-4 py-2 border border-outline text-on_surface hover:border-secondary hover:text-secondary transition uppercase tracking-widest">مسح</a>
    </form>
  </header>
  <main class="p-6 max-w-7xl mx-auto">
    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
      <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <article class="bg-surface-container-low border-t-2 border-surface-bright p-6 flex flex-col justify-between min-h-[160px] hover:bg-surface-container-highest transition-colors duration-100 relative">
            <div class="absolute top-4 left-4 w-2 h-2 bg-primary"></div>
            <div>
              <h2 class="text-xl font-headline font-bold tracking-tight"><?= htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8') ?></h2>
              <span class="text-xs font-bold uppercase tracking-widest text-secondary bg-secondary/10 px-2 py-1 border border-secondary/20">
                <?= $row['tier'] === 'vip' ? 'VIP' : 'NORMAL' ?>
              </span>
            </div>
            <div class="mt-6 flex justify-between items-end">
              <div class="text-on_surface/70 text-sm flex items-center gap-2">
                <span class="material-symbols-outlined text-[16px]">badge</span>
                UID:
              </div>
              <span class="font-headline text-sm font-bold text-secondary tracking-widest"><?= htmlspecialchars($row['ff_id'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </article>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="col-span-full p-8 bg-surface-container-low text-on_surface/70 text-center">لا يوجد أعضاء مطابقة للبحث حالياً.</div>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
