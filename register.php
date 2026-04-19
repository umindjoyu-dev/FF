<?php
require_once 'common.php';
init_session();
require_once 'db_config.php';
$error = '';
$oldName = '';
$oldFfId = '';

if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'الطلب غير صالح. حاول مرة أخرى.';
    }

    $name = trim($_POST['name'] ?? '');
    $ff_id = trim($_POST['ff_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $oldName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $oldFfId = htmlspecialchars($ff_id, ENT_QUOTES, 'UTF-8');

    if ($error === '' && ($name === '' || $ff_id === '' || $password === '' || $passwordConfirm === '')) {
        $error = 'يرجى تعبئة جميع الحقول.';
    } elseif ($error === '' && mb_strlen($name) < 3) {
        $error = 'الاسم يجب أن يتكون من 3 أحرف على الأقل.';
    } elseif ($error === '' && !preg_match('/^[\p{L}0-9\s]{3,100}$/u', $name)) {
        $error = 'الاسم يمكن أن يحتوي على أحرف وأرقام ومسافات فقط.';
    } elseif ($error === '' && !preg_match('/^[0-9]{6,15}$/', $ff_id)) {
        $error = 'الـ ID يجب أن يكون أرقاماً فقط وطوله بين 6 و15 رقماً.';
    } elseif ($error === '' && $password !== $passwordConfirm) {
        $error = 'كلمتا المرور غير متطابقتين.';
    } elseif ($error === '' && strlen($password) < 8) {
        $error = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.';
    } else {
        $conn->begin_transaction();

        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (full_name, ff_id, password_hash, status) VALUES (?, ?, ?, 'active')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('sss', $name, $ff_id, $passwordHash);
            $stmt->execute();

            $user_id = $conn->insert_id;
            $membershipStmt = $conn->prepare("INSERT INTO memberships (user_id, tier) VALUES (?, 'normal')");
            $membershipStmt->bind_param('i', $user_id);
            $membershipStmt->execute();

            $conn->commit();
            header('Location: login.php?registered=1');
            exit;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();

            if ($e->getCode() === 1062) {
                $error = 'هذا الـ ID مسجل بالفعل. حاول إدخال ID آخر.';
            } else {
                $error = 'حدث خطأ أثناء التسجيل. حاول مرة أخرى.';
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
  <title>Register - Kinetic Command</title>
  <script src="tailwind-config.js"></script>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body class="bg-surface text-on_surface min-h-screen flex flex-col">
  <?php render_site_nav('register'); ?>
  <main class="relative w-full max-w-md mx-auto p-8 bg-surface-container-low ghost-border overflow-hidden">
    <div class="absolute top-0 left-0 w-full h-[2px] bg-surface-bright"></div>
    <div class="mb-10">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-3xl font-headline font-bold uppercase tracking-tight">إنشاء حساب جديد</h1>
        <span class="material-symbols-outlined text-primary text-3xl">add_moderator</span>
      </div>
      <p class="text-xs uppercase tracking-widest text-secondary">KINETIC COMMAND // TACTICAL DATA UNIT</p>
    </div>
    <?php if ($error): ?>
      <div class="mb-6 p-4 bg-[#5c121e] text-[#ffb4b0] border border-[#ff716c]">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>
    <form method="post" action="register.php" class="space-y-8">
      <?php csrf_input_field(); ?>
      <div class="space-y-2">
        <label class="text-xs uppercase tracking-wider text-outline-variant block" for="name">الاسم</label>
        <div class="relative">
          <span class="material-symbols-outlined text-outline-variant absolute top-1/2 -translate-y-1/2 right-3">person</span>
          <input id="name" name="name" type="text" placeholder="أدخل اسمك" value="<?= $oldName ?>" class="w-full bg-transparent border-b border-outline text-on_surface focus:border-secondary focus:ring-0 pr-10 py-2 text-base" required />
        </div>
      </div>
      <div class="space-y-2">
        <label class="text-xs uppercase tracking-wider text-outline-variant block" for="ff_id">ID الخاص بك في لعبة فري فاير</label>
        <div class="relative">
          <span class="material-symbols-outlined text-outline-variant absolute top-1/2 -translate-y-1/2 right-3">tag</span>
          <input id="ff_id" name="ff_id" type="text" placeholder="1234567890" value="<?= $oldFfId ?>" class="w-full bg-transparent border-b border-outline text-on_surface focus:border-secondary focus:ring-0 pr-10 py-2 text-base" required />
        </div>
        <p class="text-[10px] text-outline mt-1">تأكد من إدخال الـ ID بشكل صحيح لضمان ربط الحساب.</p>
      </div>
      <div class="space-y-2">
        <label class="text-xs uppercase tracking-wider text-outline-variant block" for="password">كلمة المرور</label>
        <input id="password" name="password" type="password" placeholder="أدخل كلمة المرور" class="w-full bg-transparent border-b border-outline text-on_surface focus:border-secondary focus:ring-0 py-2 text-base" required />
      </div>
      <div class="space-y-2">
        <label class="text-xs uppercase tracking-wider text-outline-variant block" for="password_confirm">تأكيد كلمة المرور</label>
        <input id="password_confirm" name="password_confirm" type="password" placeholder="أعد إدخال كلمة المرور" class="w-full bg-transparent border-b border-outline text-on_surface focus:border-secondary focus:ring-0 py-2 text-base" required />
      </div>
      <button type="submit" class="w-full bg-gradient-to-tr from-primary to-primary-container text-on_surface font-headline font-bold text-lg py-4 uppercase tracking-widest border border-primary-fixed glow-primary hover:bg-primary-container transition">تأكيد التسجيل</button>
    </form>
    <p class="mt-8 text-center text-sm text-on_surface/60">لديك حساب بالفعل؟ <a href="login.php" class="text-secondary hover:text-primary transition">تسجيل الدخول</a></p>
    <div class="absolute bottom-4 left-4 w-1 h-1 bg-primary"></div>
  </main>
</body>
</html>
