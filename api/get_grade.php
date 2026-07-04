<?php
require_once '../includes/functions.php';
header('Content-Type: application/json');
$score = (float)($_GET['score'] ?? 0);
$grade = getGrade($score);
echo json_encode(['success'=>true,'score'=>$score,'grade'=>$grade['grade'],'grade_point'=>$grade['grade_point'],'remark'=>$grade['remark']]);
