<?php
/**
 * Bantu Desain — Database Setup Script
 * Akses via: http://localhost/bantudesain/setup.php
 * Hapus file ini setelah setup selesai!
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bantudesain');

header('Content-Type: text/html; charset=utf-8');

echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Setup Database — Bantu Desain</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Inter,sans-serif;background:#f0f4f0;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px}
.card{background:#fff;border-radius:16px;padding:36px;width:100%;max-width:540px;box-shadow:0 4px 24px rgba(0,0,0,.08)}
h1{font-size:1.3rem;font-weight:800;color:#111a13;margin-bottom:4px}
.sub{font-size:.875rem;color:#5a7a5c;margin-bottom:24px}
.log{background:#f7faf7;border:1px solid #dde7de;border-radius:10px;padding:20px;font-family:monospace;font-size:.82rem;line-height:1.8;max-height:340px;overflow-y:auto;margin-bottom:20px}
.ok{color:#1E6B2E;font-weight:600}.err{color:#c0392b;font-weight:600}.info{color:#5a7a5c}
.btn{display:inline-block;background:#1E6B2E;color:#fff;padding:13px 28px;border-radius:10px;font-weight:700;font-size:.9rem;text-decoration:none;margin-top:8px;margin-right:8px}
.btn.sec{background:#f0f4f0;color:#1E6B2E;border:1.5px solid #dde7de}
.warn{background:#FFF4C2;border:1px solid #ffe066;border-radius:10px;padding:14px;font-size:.82rem;color:#856404;margin-bottom:20px;display:flex;gap:10px;align-items:flex-start}
</style></head><body><div class="card">
<h1>🗄️ Setup Database Bantu Desain</h1>
<p class="sub">Script ini akan membuat database, tabel, dan data bawaan secara otomatis.</p>
<div class="warn">⚠️ <span>Hapus file <strong>setup.php</strong> setelah setup berhasil untuk keamanan!</span></div>
<div class="log" id="log">';

$log = [];
$ok = true;

function msg($type, $text) {
    echo "<div class=\"$type\">$text</div>\n";
    ob_flush(); flush();
}

try {
    // Connect without DB
    $pdo = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    msg('ok', '✅ Koneksi ke MySQL berhasil');

    // Create DB
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    msg('ok', '✅ Database <strong>' . DB_NAME . '</strong> siap');

    $pdo->exec("USE `" . DB_NAME . "`");

    // Users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `name`       VARCHAR(100) NOT NULL,
        `email`      VARCHAR(150) NOT NULL UNIQUE,
        `password`   VARCHAR(255) NOT NULL,
        `phone`      VARCHAR(20)  DEFAULT NULL,
        `role`       ENUM('client','admin') NOT NULL DEFAULT 'client',
        `avatar`     VARCHAR(255) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    msg('ok', '✅ Tabel <strong>users</strong> siap');

    // Projects table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `projects` (
        `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id`      INT UNSIGNED NOT NULL,
        `name`         VARCHAR(200) NOT NULL,
        `service_type` VARCHAR(100) NOT NULL,
        `budget`       VARCHAR(50)  DEFAULT NULL,
        `description`  TEXT         DEFAULT NULL,
        `status`       ENUM('pending','in_progress','review','done','cancelled') NOT NULL DEFAULT 'pending',
        `notes`        TEXT         DEFAULT NULL,
        `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    msg('ok', '✅ Tabel <strong>projects</strong> siap');

    // Messages table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `messages` (
        `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `project_id` INT UNSIGNED NOT NULL,
        `sender_id`  INT UNSIGNED NOT NULL,
        `message`    TEXT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`sender_id`)  REFERENCES `users`(`id`)    ON DELETE CASCADE
    ) ENGINE=InnoDB");
    msg('ok', '✅ Tabel <strong>messages</strong> siap');

    // Seed admin
    $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $chk->execute(['admin@bantudesain.com']);
    if (!$chk->fetch()) {
        $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)")
            ->execute(['Admin BantuDesain', 'admin@bantudesain.com', password_hash('Admin1234', PASSWORD_BCRYPT), 'admin']);
        msg('ok', '✅ Akun admin dibuat → <strong>admin@bantudesain.com</strong> / Admin1234');
    } else {
        msg('info', 'ℹ️ Akun admin sudah ada — dilewati');
    }

    // Seed demo client
    $chk->execute(['demo@bantudesain.com']);
    if (!$chk->fetch()) {
        $pdo->prepare("INSERT INTO users (name,email,password,phone,role) VALUES (?,?,?,?,?)")
            ->execute(['Demo User', 'demo@bantudesain.com', password_hash('Demo1234', PASSWORD_BCRYPT), '08123456789', 'client']);
        $demoId = $pdo->lastInsertId();
        msg('ok', '✅ Akun demo dibuat → <strong>demo@bantudesain.com</strong> / Demo1234');

        // Sample projects
        $ins = $pdo->prepare("INSERT INTO projects (user_id,name,service_type,budget,description,status) VALUES (?,?,?,?,?,?)");
        $ins->execute([$demoId, 'Logo Modern Tech Startup', 'Logo Design',   'Rp 1.000.000', 'Logo minimalist untuk startup teknologi.',  'in_progress']);
        $ins->execute([$demoId, 'E-Commerce App UI',        'UI/UX Design',  'Rp 3.000.000', 'Desain UI untuk aplikasi belanja online.',   'review']);
        $ins->execute([$demoId, 'Social Media Content Kit', 'Social Media',  'Rp 500.000',   'Paket konten Instagram & LinkedIn bulanan.', 'pending']);
        $ins->execute([$demoId, 'Brand Identity Package',   'Branding',      'Rp 5.000.000', 'Branding lengkap termasuk guideline.',       'done']);
        msg('ok', '✅ Sample proyek demo dibuat (4 proyek)');
    } else {
        msg('info', 'ℹ️ Demo user sudah ada — dilewati');
    }

    msg('ok', '<br>🎉 <strong>Setup selesai!</strong> Database siap digunakan.');

} catch (PDOException $e) {
    msg('err', '❌ Error: ' . htmlspecialchars($e->getMessage()));
    $ok = false;
}

echo '</div>';

if ($ok) {
    echo '<a href="login.html" class="btn">→ Pergi ke Login</a>';
    echo '<a href="admin-dashboard.html" class="btn sec">⚙️ Admin Dashboard</a>';
}

echo '</div></body></html>';
