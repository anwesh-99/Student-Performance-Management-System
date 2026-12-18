<?php
require_once __DIR__ . '/config/config.php';

$notice = '';
$error = '';
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . DB_NAME . '`');
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(80) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS students (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        student_code VARCHAR(40) NOT NULL UNIQUE,
        full_name VARCHAR(150) NOT NULL,
        email VARCHAR(150) DEFAULT NULL,
        class_name VARCHAR(80) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS subjects (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        subject_code VARCHAR(30) NOT NULL UNIQUE,
        subject_name VARCHAR(120) NOT NULL,
        max_marks DECIMAL(7,2) NOT NULL DEFAULT 100
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS marks (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        student_id INT UNSIGNED NOT NULL,
        subject_id INT UNSIGNED NOT NULL,
        exam_name VARCHAR(100) NOT NULL,
        marks_obtained DECIMAL(7,2) NOT NULL,
        exam_date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_result (student_id, subject_id, exam_name),
        CONSTRAINT fk_marks_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        CONSTRAINT fk_marks_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        student_id INT UNSIGNED NOT NULL,
        attendance_date DATE NOT NULL,
        status ENUM('Present','Absent','Late') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_attendance (student_id, attendance_date),
        CONSTRAINT fk_attendance_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    $check = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $check->execute(['admin']);
    if (!$check->fetch()) {
        $insert = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
        $insert->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT)]);
    }
    $notice = 'Installation completed. Your database and tables are ready.';
} catch (Throwable $ex) {
    $error = $ex->getMessage();
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install Student Performance Manager</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="auth-page"><main class="auth-card"><div class="brand-mark">SP</div><h1>Project setup</h1>
<?php if ($notice): ?><div class="alert success"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div><p>Login details:</p><p><b>Username:</b> admin<br><b>Password:</b> admin123</p><p class="muted">For safety, delete or rename install.php after setup.</p><a class="btn full" href="login.php">Go to login</a><?php else: ?><div class="alert error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><p>Check that MySQL is running and config/config.php has the correct credentials.</p><?php endif; ?>
</main></body></html>
