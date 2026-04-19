# Free Fire Community Hub

هذا المجلد يحتوي على مشروع **Kinetic Command** لبناء واجهة إدارة مجتمع Free Fire باستخدام PHP و MySQL.

## محتويات
- `index.php` - الصفحة الرئيسية للموقع مع عرض إحصائيات عامة.
- `login.php` - صفحة تسجيل الدخول الآمن بالمصادقة عبر `ff_id` وكلمة المرور.
- `register.php` - صفحة التسجيل مع تخزين كلمة المرور المشفرة وإنشاء عضوية عادية.
- `roster.php` - صفحة عرض قائمة الأعضاء مع دعم البحث واستعلام أحدث حالة عضوية.
- `dashboard.php` - لوحة تحكم محتوى محمي تُعرض للمستخدمين بعد تسجيل الدخول.
- `membership.php` - واجهة إدارة العضويات للمسؤولين لترقية وتخفيض الأعضاء، مع دعم انتهاء صلاحية VIP.
- `logout.php` - إنهاء الجلسة وإعادة التوجيه إلى صفحة الدخول.
- `common.php` - دوال مشتركة لإدارة الجلسات، حماية CSRF، وعرض شريط التنقل.
- `db_config.php` - تهيئة اتصال MySQL.
- `css/styles.css` - أنماط ثانوية مشتركة.
- `legacy_design_archive/` - مجموعة تصميمات وواجهات مرجعية قديمة، احتفظ بها للرجوع فقط ولا تُستخدم في التطبيق الرئيسي.

## إعداد قاعدة البيانات
1. أنشئ قاعدة البيانات و الجدول في MySQL:

```sql
CREATE DATABASE kinetic_db;
USE kinetic_db;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    ff_id VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NULL,
    password_hash VARCHAR(255) NULL,
    role ENUM('admin', 'moderator', 'member') DEFAULT 'member',
    status ENUM('active', 'banned', 'pending') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ff_id (ff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE memberships (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    tier ENUM('normal', 'vip', 'mvp') DEFAULT 'normal',
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    action VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
```

2. تأكد من تحديث إعدادات الاتصال في `db_config.php` لتطابق بيئتك المحلية.

## تشغيل المشروع
- استخدم XAMPP أو أي خادم PHP محلي.
- يمكن أيضًا تشغيله عبر PHP built-in server من مجلد المشروع:

```bash
php -S localhost:8000
```

- افتح في المتصفح:

```text
http://localhost:8000/index.php
```

## ملاحظات
- `common.php` يوفر دوال الجلسة (`init_session`)، حماية CSRF، و`render_site_nav()`.
- `login.php` يعتمد على `password_verify()` للتحقق من كلمة المرور، ويؤمن المستخدم بعد التحقق.
- `login.php` يتضمن إغلاق حساب مؤقت عند عدة محاولات فاشلة متتالية ويستخدم سجل النشاط لمتابعة حالات الدخول.
- `register.php` يستخدم `password_hash()` لحفظ كلمة المرور بشكل آمن.
- `activity_logs` يسجل أحداث تسجيل الدخول والتغييرات في العضوية مع عنوان IP.
- `roster.php` يعرض سجل المستخدمين مع أحدث حالة `tier` من جدول `memberships`.
- `membership.php` هو واجهة خاصة بمسؤولي `admin` لترقية/تخفيض العضويات.
- `dashboard.php` يعرض إحصائيات الأعضاء وVIP بعد تسجيل الدخول.
- `logout.php` يدمر الجلسة ويزيل كوكي الجلسة قبل إعادة التوجيه.
