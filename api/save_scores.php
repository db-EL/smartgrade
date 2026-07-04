<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
require_auth(['admin','lecturer']);
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('POST only',405);

$data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
if (!verifyCsrf($data['csrf_token'] ?? '')) jsonError('Invalid CSRF token',403);

$courseId  = (int)($data['course_id']  ?? 0);
$sessionId = (int)($data['session_id'] ?? 0);
$semester  = in_array($data['semester']??'',['first','second'])?$data['semester']:'first';
$scores    = $data['scores'] ?? [];

if (!$courseId || !$sessionId) jsonError('Missing course or session');
if (empty($scores)) jsonError('No scores provided');

try {
    $pdo = getDB();
    if (isLecturer()) {
        $chk = $pdo->prepare("SELECT id FROM courses WHERE id=? AND lecturer_id=?");
        $chk->execute([$courseId,$_SESSION['user_id']]);
        if (!$chk->fetch()) jsonError('Not authorised for this course',403);
    }
    $saved=0; $errors=[];
    foreach ($scores as $sc) {
        $sid  = (int)($sc['student_id']??0);
        $ca   = sanitizeFloat($sc['ca_score']??0,0,40);
        $exam = sanitizeFloat($sc['exam_score']??0,0,60);
        if ($sid) {
            if (saveResult($sid,$courseId,$ca,$exam,$sessionId,$semester,$_SESSION['user_id'])) $saved++;
            else $errors[]=$sid;
        }
    }
    jsonSuccess("$saved score(s) saved.",['saved'=>$saved,'errors'=>$errors]);
} catch(\Throwable $e) {
    jsonError('Server error: '.$e->getMessage(),500);
}
