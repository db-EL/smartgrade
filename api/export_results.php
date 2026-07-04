<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth(['admin','lecturer','student']);

$sessionId = (int)($_GET['session_id'] ?? 0);
$semester  = sanitize($_GET['semester'] ?? '');
$studentId = 0;
$where = ['r.is_published=1']; $params = [];

if (isStudent()) {
    $stu = getStudentByUser($_SESSION['user_id']); $studentId = (int)($stu['id']??0);
    $where[] = 'r.student_id=?'; $params[] = $studentId;
} elseif (isLecturer()) {
    $where[] = 'c.lecturer_id=?'; $params[] = $_SESSION['user_id'];
}
if ($sessionId) { $where[] = 'r.session_id=?'; $params[] = $sessionId; }
if ($semester)  { $where[] = 'r.semester=?';   $params[] = $semester;  }

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT u.fullname,s.matric_number,d.name as dept,s.level,c.course_code,c.course_name,c.credit_units,r.ca_score,r.exam_score,r.total_score,r.grade,r.grade_point,r.semester,a.session_name FROM results r JOIN students s ON r.student_id=s.id JOIN users u ON s.user_id=u.id JOIN courses c ON r.course_id=c.id JOIN departments d ON s.department_id=d.id JOIN academic_sessions a ON r.session_id=a.id WHERE ".implode(' AND ',$where)." ORDER BY u.fullname,c.course_code");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch(\Throwable $e) { die('Error'); }

$fn = 'results-'.date('Ymd').'.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="'.$fn.'"');
header('Cache-Control: no-cache');

$out = fopen('php://output','w');
fprintf($out,chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
fputcsv($out,['Full Name','Matric No.','Department','Level','Course Code','Course Name','Credit Units','CA','Exam','Total','Grade','Grade Point','Semester','Session']);
foreach ($rows as $r) fputcsv($out,array_values($r));
fclose($out);
