<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$pdo = db();
$page = $_GET['page'] ?? 'dashboard';
$allowed = ['dashboard','students','subjects','marks','attendance','reports'];
if (!in_array($page, $allowed, true)) $page = 'dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'student_add') {
            $q = $pdo->prepare('INSERT INTO students (student_code, full_name, email, class_name) VALUES (?, ?, ?, ?)');
            $q->execute([trim($_POST['student_code']), trim($_POST['full_name']), trim($_POST['email']), trim($_POST['class_name'])]);
            flash('Student added successfully.');
        } elseif ($action === 'student_delete') {
            $q = $pdo->prepare('DELETE FROM students WHERE id = ?'); $q->execute([(int)$_POST['id']]);
            flash('Student and related records deleted.');
        } elseif ($action === 'subject_add') {
            $max = (float)$_POST['max_marks'];
            if ($max <= 0) throw new RuntimeException('Maximum marks must be greater than zero.');
            $q = $pdo->prepare('INSERT INTO subjects (subject_code, subject_name, max_marks) VALUES (?, ?, ?)');
            $q->execute([trim($_POST['subject_code']), trim($_POST['subject_name']), $max]);
            flash('Subject added successfully.');
        } elseif ($action === 'subject_delete') {
            $q = $pdo->prepare('DELETE FROM subjects WHERE id = ?'); $q->execute([(int)$_POST['id']]);
            flash('Subject and related marks deleted.');
        } elseif ($action === 'mark_add') {
            $sid = (int)$_POST['student_id']; $subid = (int)$_POST['subject_id']; $score = (float)$_POST['marks_obtained'];
            $q = $pdo->prepare('SELECT max_marks FROM subjects WHERE id = ?'); $q->execute([$subid]); $subject = $q->fetch();
            if (!$subject || $score < 0 || $score > (float)$subject['max_marks']) throw new RuntimeException('Enter marks between zero and the subject maximum.');
            $q = $pdo->prepare('INSERT INTO marks (student_id, subject_id, exam_name, marks_obtained, exam_date) VALUES (?, ?, ?, ?, ?)');
            $q->execute([$sid, $subid, trim($_POST['exam_name']), $score, $_POST['exam_date']]);
            flash('Marks saved successfully.');
        } elseif ($action === 'attendance_add') {
            $q = $pdo->prepare('INSERT INTO attendance (student_id, attendance_date, status) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)');
            $q->execute([(int)$_POST['student_id'], $_POST['attendance_date'], $_POST['status']]);
            flash('Attendance saved. Existing attendance for that student/date is updated.');
        }
    } catch (PDOException $ex) {
        $message = $ex->getCode() === '23000' ? 'This record already exists. Check the code or exam entry.' : 'Database error. Check your entries and try again.';
        flash($message, 'error');
    } catch (Throwable $ex) { flash($ex->getMessage(), 'error'); }
    header('Location: index.php?page=' . urlencode($page)); exit;
}

$students = $pdo->query('SELECT * FROM students ORDER BY full_name')->fetchAll();
$subjects = $pdo->query('SELECT * FROM subjects ORDER BY subject_name')->fetchAll();
$stats = [
 'students' => (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
 'subjects' => (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
 'marks' => (int)$pdo->query('SELECT COUNT(*) FROM marks')->fetchColumn(),
 'attendance' => (int)$pdo->query('SELECT COUNT(*) FROM attendance')->fetchColumn()
];
$recent = $pdo->query('SELECT m.exam_name, m.marks_obtained, m.exam_date, s.full_name, sub.subject_name, sub.max_marks FROM marks m JOIN students s ON s.id=m.student_id JOIN subjects sub ON sub.id=m.subject_id ORDER BY m.id DESC LIMIT 7')->fetchAll();
$markRows = $pdo->query('SELECT m.*, s.full_name, sub.subject_name, sub.max_marks FROM marks m JOIN students s ON s.id=m.student_id JOIN subjects sub ON sub.id=m.subject_id ORDER BY m.exam_date DESC, m.id DESC')->fetchAll();
$attendanceRows = $pdo->query('SELECT a.*, s.full_name FROM attendance a JOIN students s ON s.id=a.student_id ORDER BY a.attendance_date DESC, a.id DESC LIMIT 100')->fetchAll();
$reportRows = $pdo->query('SELECT s.id, s.student_code, s.full_name, s.class_name, COUNT(m.id) AS exams, COALESCE(SUM(m.marks_obtained),0) AS scored, COALESCE(SUM(sub.max_marks),0) AS possible FROM students s LEFT JOIN marks m ON m.student_id=s.id LEFT JOIN subjects sub ON sub.id=m.subject_id GROUP BY s.id ORDER BY s.full_name')->fetchAll();
function nav_active(string $current, string $target): string { return $current === $target ? 'active' : ''; }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e(ucfirst($page)) ?> | <?= e(APP_NAME) ?></title><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="app-shell"><aside class="sidebar"><a class="brand" href="index.php"><span class="brand-mark">SP</span><span>Student<span class="brand-light">Manager</span></span></a><div class="side-label">WORKSPACE</div>
<nav><a class="<?= nav_active($page,'dashboard') ?>" href="index.php">▦ <span>Dashboard</span></a><a class="<?= nav_active($page,'students') ?>" href="index.php?page=students">♙ <span>Students</span></a><a class="<?= nav_active($page,'subjects') ?>" href="index.php?page=subjects">▤ <span>Subjects</span></a><a class="<?= nav_active($page,'marks') ?>" href="index.php?page=marks">◈ <span>Marks</span></a><a class="<?= nav_active($page,'attendance') ?>" href="index.php?page=attendance">◷ <span>Attendance</span></a><a class="<?= nav_active($page,'reports') ?>" href="index.php?page=reports">▥ <span>Reports</span></a></nav>
<div class="sidebar-bottom"><div class="avatar"><?= e(strtoupper(substr($_SESSION['username'],0,1))) ?></div><div><b><?= e($_SESSION['username']) ?></b><small>Administrator</small></div><a class="logout" href="logout.php" title="Sign out">↗</a></div></aside>
<main class="main-area"><header class="topbar"><div><p class="eyebrow">STUDENT PERFORMANCE MANAGEMENT</p><h1><?= e(ucfirst($page)) ?></h1></div><div class="top-user">Academic year <b><?= date('Y') ?>–<?= date('Y')+1 ?></b></div></header><section class="content"><?php show_flash(); ?>
<?php if ($page === 'dashboard'): ?>
<div class="welcome"><div><p class="eyebrow">OVERVIEW</p><h2>Good work starts with clear insights.</h2><p>Manage student records, assessments and attendance from one place.</p></div><div class="welcome-icon">✦</div></div>
<div class="stat-grid"><div class="stat-card"><span>Total students</span><strong><?= $stats['students'] ?></strong><small>Registered learners</small></div><div class="stat-card"><span>Subjects</span><strong><?= $stats['subjects'] ?></strong><small>Available subjects</small></div><div class="stat-card"><span>Mark entries</span><strong><?= $stats['marks'] ?></strong><small>Assessment records</small></div><div class="stat-card"><span>Attendance entries</span><strong><?= $stats['attendance'] ?></strong><small>Daily records</small></div></div>
<div class="panel"><div class="panel-heading"><div><h3>Recent assessment entries</h3><p>Latest marks recorded in the system.</p></div><a class="text-link" href="index.php?page=marks">View marks →</a></div><div class="table-wrap"><table><thead><tr><th>Student</th><th>Subject</th><th>Exam</th><th>Score</th><th>Date</th></tr></thead><tbody><?php foreach ($recent as $r): ?><tr><td><b><?= e($r['full_name']) ?></b></td><td><?= e($r['subject_name']) ?></td><td><?= e($r['exam_name']) ?></td><td><?= e($r['marks_obtained']) ?> / <?= e($r['max_marks']) ?></td><td><?= e($r['exam_date']) ?></td></tr><?php endforeach; ?><?php if (!$recent): ?><tr><td colspan="5" class="empty">No marks recorded yet. Add students, subjects and marks to get started.</td></tr><?php endif; ?></tbody></table></div></div>
<?php elseif ($page === 'students'): ?>
<div class="two-col"><div class="panel"><div class="panel-heading"><div><h3>Add student</h3><p>Create a student profile.</p></div></div><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="student_add"><label>Student ID<input name="student_code" required maxlength="40" placeholder="STU-001"></label><label>Full name<input name="full_name" required maxlength="150"></label><label>Email<input type="email" name="email"></label><label>Class / Grade<input name="class_name" required placeholder="Class 10"></label><button class="btn">Add student</button></form></div><div class="panel tip-panel"><h3>Student records</h3><p>Use a unique student ID for each learner. Deleting a student also removes their marks and attendance records.</p></div></div>
<div class="panel"><div class="panel-heading"><div><h3>All students</h3><p><?= count($students) ?> registered students</p></div></div><div class="table-wrap"><table><thead><tr><th>Student ID</th><th>Name</th><th>Class</th><th>Email</th><th>Action</th></tr></thead><tbody><?php foreach ($students as $s): ?><tr><td><?= e($s['student_code']) ?></td><td><b><?= e($s['full_name']) ?></b></td><td><?= e($s['class_name']) ?></td><td><?= e($s['email']) ?></td><td><form method="post" onsubmit="return confirm('Delete this student and all related records?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="student_delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="link-danger">Delete</button></form></td></tr><?php endforeach; ?><?php if (!$students): ?><tr><td colspan="5" class="empty">No students yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php elseif ($page === 'subjects'): ?>
<div class="panel narrow"><div class="panel-heading"><div><h3>Add subject</h3><p>Set a subject and its maximum marks.</p></div></div><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="subject_add"><label>Subject code<input name="subject_code" required placeholder="MATH"></label><label>Subject name<input name="subject_name" required placeholder="Mathematics"></label><label>Maximum marks<input type="number" name="max_marks" min="1" step="0.01" value="100" required></label><button class="btn">Add subject</button></form></div>
<div class="panel"><div class="panel-heading"><div><h3>Subject list</h3><p><?= count($subjects) ?> subjects configured</p></div></div><div class="table-wrap"><table><thead><tr><th>Code</th><th>Subject</th><th>Maximum marks</th><th>Action</th></tr></thead><tbody><?php foreach ($subjects as $s): ?><tr><td><?= e($s['subject_code']) ?></td><td><b><?= e($s['subject_name']) ?></b></td><td><?= e($s['max_marks']) ?></td><td><form method="post" onsubmit="return confirm('Delete subject and its mark records?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="subject_delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="link-danger">Delete</button></form></td></tr><?php endforeach; ?><?php if (!$subjects): ?><tr><td colspan="4" class="empty">No subjects added yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php elseif ($page === 'marks'): ?>
<div class="panel"><div class="panel-heading"><div><h3>Record marks</h3><p>Enter one assessment result for a student and subject.</p></div></div><?php if (!$students || !$subjects): ?><div class="alert error">Add at least one student and one subject before entering marks.</div><?php else: ?><form method="post" class="form-grid four"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="mark_add"><label>Student<select name="student_id" required><?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['student_code'].' - '.$s['full_name']) ?></option><?php endforeach; ?></select></label><label>Subject<select name="subject_id" required><?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['subject_name'].' (max '.$s['max_marks'].')') ?></option><?php endforeach; ?></select></label><label>Exam name<input name="exam_name" required placeholder="Unit Test 1"></label><label>Marks obtained<input type="number" name="marks_obtained" min="0" step="0.01" required></label><label>Exam date<input type="date" name="exam_date" value="<?= date('Y-m-d') ?>" required></label><button class="btn">Save marks</button></form><?php endif; ?></div>
<div class="panel"><div class="panel-heading"><div><h3>Assessment records</h3><p><?= count($markRows) ?> results recorded</p></div></div><div class="table-wrap"><table><thead><tr><th>Student</th><th>Subject</th><th>Exam</th><th>Score</th><th>Percentage</th><th>Date</th></tr></thead><tbody><?php foreach ($markRows as $r): $pct=(float)$r['max_marks']>0?((float)$r['marks_obtained']/(float)$r['max_marks']*100):0; ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['subject_name']) ?></td><td><?= e($r['exam_name']) ?></td><td><?= e($r['marks_obtained']) ?> / <?= e($r['max_marks']) ?></td><td><span class="pill"><?= number_format($pct,1) ?>% · <?= e(grade_for($pct)) ?></span></td><td><?= e($r['exam_date']) ?></td></tr><?php endforeach; ?><?php if (!$markRows): ?><tr><td colspan="6" class="empty">No assessment records yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php elseif ($page === 'attendance'): ?>
<div class="panel narrow"><div class="panel-heading"><div><h3>Mark attendance</h3><p>One attendance status per student per date.</p></div></div><?php if (!$students): ?><div class="alert error">Add a student first.</div><?php else: ?><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="attendance_add"><label>Student<select name="student_id"><?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['student_code'].' - '.$s['full_name']) ?></option><?php endforeach; ?></select></label><label>Date<input type="date" name="attendance_date" value="<?= date('Y-m-d') ?>" required></label><label>Status<select name="status"><option>Present</option><option>Absent</option><option>Late</option></select></label><button class="btn">Save attendance</button></form><?php endif; ?></div>
<div class="panel"><div class="panel-heading"><div><h3>Recent attendance</h3><p>Latest 100 entries</p></div></div><div class="table-wrap"><table><thead><tr><th>Student</th><th>Date</th><th>Status</th></tr></thead><tbody><?php foreach ($attendanceRows as $a): ?><tr><td><?= e($a['full_name']) ?></td><td><?= e($a['attendance_date']) ?></td><td><span class="status <?= strtolower($a['status']) ?>"><?= e($a['status']) ?></span></td></tr><?php endforeach; ?><?php if (!$attendanceRows): ?><tr><td colspan="3" class="empty">No attendance entries yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php elseif ($page === 'reports'): ?>
<div class="panel"><div class="panel-heading"><div><h3>Student performance summary</h3><p>Overall percentage is calculated from all recorded marks and subject maximums.</p></div><button class="btn secondary" onclick="window.print()">Print report</button></div><div class="table-wrap"><table><thead><tr><th>Student ID</th><th>Student</th><th>Class</th><th>Assessments</th><th>Score</th><th>Overall %</th><th>Grade</th></tr></thead><tbody><?php foreach ($reportRows as $r): $pct=(float)$r['possible']>0?((float)$r['scored']/(float)$r['possible']*100):0; ?><tr><td><?= e($r['student_code']) ?></td><td><b><?= e($r['full_name']) ?></b></td><td><?= e($r['class_name']) ?></td><td><?= (int)$r['exams'] ?></td><td><?= number_format((float)$r['scored'],1) ?> / <?= number_format((float)$r['possible'],1) ?></td><td><?= $r['possible'] ? number_format($pct,1).'%' : '—' ?></td><td><?= $r['possible'] ? '<span class="pill">'.e(grade_for($pct)).'</span>' : '—' ?></td></tr><?php endforeach; ?><?php if (!$reportRows): ?><tr><td colspan="7" class="empty">Add students and marks to generate reports.</td></tr><?php endif; ?></tbody></table></div></div>
<?php endif; ?>
<footer class="footer">Student Performance Manager <span>Built with PHP · MySQL · HTML · CSS · JavaScript</span></footer></section></main></div><script src="assets/app.js"></script></body></html>
