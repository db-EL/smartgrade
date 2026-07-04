<?php


// ── Database singleton ────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $host = 'localhost'; $db = 'smartgrade_db'; $user = 'root'; $pass = '';
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        die('<div style="font-family:sans-serif;max-width:600px;margin:3rem auto;padding:2rem;border:1px solid #e74c3c;border-radius:12px;background:#fff5f5">
            <h2 style="color:#e74c3c;margin-bottom:1rem">⚠️ Database Connection Failed</h2>
            <p style="margin-bottom:.5rem"><strong>Error:</strong> '.$e->getMessage().'</p>
            <p style="margin-bottom:.5rem;color:#666">Make sure:</p>
            <ul style="color:#666;padding-left:1.5rem;line-height:1.9">
              <li>XAMPP <strong>MySQL</strong> is running (green in Control Panel)</li>
              <li>You imported <code>db_schema.sql</code> into <code>smartgrade_db</code></li>
              <li>DB credentials in <code>includes/functions.php</code> are correct</li>
            </ul>
            <a href="../setup/check.php" style="color:#1a7a4a;font-weight:600">Run Setup Checker →</a>
          </div>');
    }
    return $pdo;
}

// ── Input sanitisation ────────────────────────────────────────
function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}
function sanitizeFloat(mixed $val, float $min=0, float $max=100): float {
    $f = (float)$val;
    return max($min, min($max, $f));
}

// ── CSRF ──────────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="'.csrfToken().'">';
}
function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ── Auth helpers ──────────────────────────────────────────────
function currentUser(): array {
    return [
        'id'       => (int)($_SESSION['user_id']   ?? 0),
        'fullname' => $_SESSION['user_name'] ?? 'Unknown',
        'role'     => $_SESSION['role']      ?? 'student',
    ];
}
function isAdmin():    bool { return ($_SESSION['role'] ?? '') === 'admin';    }
function isLecturer(): bool { return ($_SESSION['role'] ?? '') === 'lecturer'; }
function isStudent():  bool { return ($_SESSION['role'] ?? '') === 'student';  }

// ── Audit log ─────────────────────────────────────────────────
function logAudit(?int $userId, string $action, ?string $table=null, ?int $recordId=null, ?string $extra=null): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $note = $extra ? " ($extra)" : '';
        getDB()->prepare("INSERT INTO audit_log (user_id,action,table_name,record_id,ip_address) VALUES (?,?,?,?,?)")
               ->execute([$userId, $action.$note, $table, $recordId, $ip]);
    } catch(\Throwable $e) { /* silent */ }
}

// ── Grade lookup ──────────────────────────────────────────────
function getGrade(float $total): array {
    try {
        $stmt = getDB()->prepare("SELECT grade,grade_point,remark FROM grade_config WHERE ? BETWEEN min_score AND max_score LIMIT 1");
        $stmt->execute([$total]);
        $row = $stmt->fetch();
        if ($row) return $row;
    } catch(\Throwable $e) {}
    // Fallback
    if ($total>=70) return ['grade'=>'A','grade_point'=>5.0,'remark'=>'Excellent'];
    if ($total>=60) return ['grade'=>'B','grade_point'=>4.0,'remark'=>'Very Good'];
    if ($total>=50) return ['grade'=>'C','grade_point'=>3.0,'remark'=>'Good'];
    if ($total>=45) return ['grade'=>'D','grade_point'=>2.0,'remark'=>'Pass'];
    if ($total>=40) return ['grade'=>'E','grade_point'=>1.0,'remark'=>'Conditional Pass'];
    return ['grade'=>'F','grade_point'=>0.0,'remark'=>'Fail'];
}

// ── Save / update a result ────────────────────────────────────
function saveResult(int $studentId, int $courseId, float $ca, float $exam, int $sessionId, string $semester, int $enteredBy): bool {
    $total    = $ca + $exam;
    $gradeRow = getGrade($total);
    try {
        $pdo = getDB();
        $pdo->prepare("
            INSERT INTO results (student_id,course_id,ca_score,exam_score,grade,grade_point,semester,session_id,entered_by,is_published)
            VALUES (?,?,?,?,?,?,?,?,?,1)
            ON DUPLICATE KEY UPDATE
              ca_score=VALUES(ca_score), exam_score=VALUES(exam_score),
              grade=VALUES(grade), grade_point=VALUES(grade_point),
              entered_by=VALUES(entered_by), is_published=1")
            ->execute([$studentId,$courseId,$ca,$exam,$gradeRow['grade'],$gradeRow['grade_point'],$semester,$sessionId,$enteredBy]);
        // Recompute GPA
        computeAndStoreGPA($studentId, $sessionId, $semester);
        return true;
    } catch(\Throwable $e) {
        error_log('saveResult error: '.$e->getMessage());
        return false;
    }
}

// ── GPA computation ───────────────────────────────────────────
function computeAndStoreGPA(int $studentId, int $sessionId, string $semester): void {
    try {
        $pdo = getDB();
        $row = $pdo->prepare("
            SELECT SUM(c.credit_units) as tu, SUM(c.credit_units*r.grade_point) as tp
            FROM results r JOIN courses c ON r.course_id=c.id
            WHERE r.student_id=? AND r.session_id=? AND r.semester=?");
        $row->execute([$studentId,$sessionId,$semester]);
        $sem = $row->fetch();
        $tu  = (int)($sem['tu'] ?? 0);
        $tp  = (float)($sem['tp'] ?? 0);
        $gpa = $tu>0 ? round($tp/$tu, 2) : 0;

        // CGPA across all
        $all = $pdo->prepare("SELECT SUM(c.credit_units) as atu, SUM(c.credit_units*r.grade_point) as atp FROM results r JOIN courses c ON r.course_id=c.id WHERE r.student_id=?");
        $all->execute([$studentId]); $allRow=$all->fetch();
        $atu  = (int)($allRow['atu'] ?? 0);
        $atp  = (float)($allRow['atp'] ?? 0);
        $cgpa = $atu>0 ? round($atp/$atu, 2) : 0;
        $cls  = classifyCGPA($cgpa);

        $pdo->prepare("INSERT INTO gpa_records (student_id,session_id,semester,gpa,total_units,total_points,cgpa,classification)
            VALUES (?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE gpa=VALUES(gpa),total_units=VALUES(total_units),
            total_points=VALUES(total_points),cgpa=VALUES(cgpa),classification=VALUES(classification)")
            ->execute([$studentId,$sessionId,$semester,$gpa,$tu,$tp,$cgpa,$cls]);
    } catch(\Throwable $e) { /* silent */ }
}

// ── Calculate GPA (for display) ───────────────────────────────
function calculateGPA(int $studentId, int $sessionId, string $semester): array {
    try {
        $pdo  = getDB();
        $stmt = $pdo->prepare("
            SELECT r.ca_score,r.exam_score,r.total_score,r.grade,r.grade_point,
                   c.course_code,c.course_name,c.credit_units,
                   (c.credit_units*r.grade_point) as quality_points
            FROM results r JOIN courses c ON r.course_id=c.id
            WHERE r.student_id=? AND r.session_id=? AND r.semester=? AND r.is_published=1");
        $stmt->execute([$studentId,$sessionId,$semester]);
        $rows = $stmt->fetchAll();
        if (empty($rows)) throw new \Exception('no rows');
        $tu = array_sum(array_column($rows,'credit_units'));
        $tp = array_sum(array_column($rows,'quality_points'));
        return ['gpa'=>$tu>0?round($tp/$tu,2):0,'total_units'=>$tu,'total_points'=>$tp,'courses'=>$rows];
    } catch(\Throwable $e) {
        return ['gpa'=>0,'total_units'=>0,'total_points'=>0,'courses'=>[]];
    }
}

// ── Calculate CGPA ────────────────────────────────────────────
function calculateCGPA(int $studentId): array {
    try {
        $pdo  = getDB();
        $stmt = $pdo->prepare("
            SELECT SUM(c.credit_units) as tu, SUM(c.credit_units*r.grade_point) as tp
            FROM results r JOIN courses c ON r.course_id=c.id
            WHERE r.student_id=? AND r.is_published=1");
        $stmt->execute([$studentId]);
        $row  = $stmt->fetch();
        $tu   = (int)($row['tu']??0);
        $tp   = (float)($row['tp']??0);
        $cgpa = $tu>0 ? round($tp/$tu,2) : 0;
        return ['cgpa'=>$cgpa,'classification'=>classifyCGPA($cgpa),'total_units'=>$tu,'total_points'=>$tp];
    } catch(\Throwable $e) {
        return ['cgpa'=>0,'classification'=>'N/A','total_units'=>0,'total_points'=>0];
    }
}

// ── Degree classification ─────────────────────────────────────
function classifyCGPA(float $cgpa): string {
    if ($cgpa >= 4.50) return 'First Class Honours';
    if ($cgpa >= 3.50) return 'Second Class Upper Division';
    if ($cgpa >= 2.40) return 'Second Class Lower Division';
    if ($cgpa >= 1.50) return 'Third Class Honours';
    return 'Pass';
}

// ── Get student by user_id ────────────────────────────────────
function getStudentByUser(int $userId): array {
    try {
        $pdo  = getDB();
        $stmt = $pdo->prepare("
            SELECT s.*,u.fullname,u.email,d.name as department_name,d.code as dept_code,d.faculty
            FROM students s JOIN users u ON s.user_id=u.id
            JOIN departments d ON s.department_id=d.id
            WHERE s.user_id=? LIMIT 1");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: [];
    } catch(\Throwable $e) { return []; }
}

// ── Get student results ───────────────────────────────────────
function getStudentResults(int $studentId, int $sessionId, string $semester): array {
    try {
        $stmt = getDB()->prepare("
            SELECT r.*,c.course_code,c.course_name,c.credit_units,
                   (c.credit_units*r.grade_point) as quality_points
            FROM results r JOIN courses c ON r.course_id=c.id
            WHERE r.student_id=? AND r.session_id=? AND r.semester=? AND r.is_published=1
            ORDER BY c.course_code");
        $stmt->execute([$studentId,$sessionId,$semester]);
        return $stmt->fetchAll();
    } catch(\Throwable $e) { return []; }
}

// ── Admin stats ───────────────────────────────────────────────
function getAdminStats(): array {
    try {
        $pdo = getDB();
        return [
            'total_students' => (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn(),
            'total_courses'  => (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE is_active=1")->fetchColumn(),
            'total_results'  => (int)$pdo->query("SELECT COUNT(*) FROM results")->fetchColumn(),
            'avg_gpa'        => (float)$pdo->query("SELECT ROUND(AVG(cgpa),2) FROM gpa_records")->fetchColumn(),
            'pass_rate'      => (float)($pdo->query("SELECT ROUND(SUM(grade!='F')*100/COUNT(*),1) FROM results")->fetchColumn() ?: 0),
        ];
    } catch(\Throwable $e) {
        return ['total_students'=>0,'total_courses'=>0,'total_results'=>0,'avg_gpa'=>0,'pass_rate'=>0];
    }
}

// ── API helpers ───────────────────────────────────────────────
function jsonResponse(array $data, int $code=200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
function jsonSuccess(string $msg, array $extra=[]): never {
    jsonResponse(array_merge(['success'=>true,'message'=>$msg],$extra));
}
function jsonError(string $msg, int $code=400): never {
    jsonResponse(['success'=>false,'message'=>$msg],$code);
}
