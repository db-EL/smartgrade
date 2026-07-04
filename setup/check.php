<?php
$checks = [];
$checks[]=['PHP Version (8.0+)', version_compare(PHP_VERSION,'8.0','>='), PHP_VERSION];
$checks[]=['PDO Extension', extension_loaded('pdo'), ''];
$checks[]=['PDO MySQL', extension_loaded('pdo_mysql'), ''];
$checks[]=['OpenSSL', extension_loaded('openssl'), ''];
$checks[]=['Mbstring', extension_loaded('mbstring'), ''];

// DB connection test
$dbOk=false; $dbMsg='';
try {
    $p=new PDO('mysql:host=localhost;dbname=smartgrade_db;charset=utf8mb4','root','');
    $tables=(int)$p->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='smartgrade_db'")->fetchColumn();
    $dbOk=true; $dbMsg="Connected! $tables tables found.";
} catch(Exception $e){ $dbMsg=$e->getMessage(); }
$checks[]=['MySQL Connection', $dbOk, $dbMsg];
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup Check — SmartGrade</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>*{box-sizing:border-box;margin:0;padding:0}body{font-family:'Segoe UI',sans-serif;background:#f0faf4;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem}.card{background:white;border-radius:16px;padding:2rem;max-width:560px;width:100%;box-shadow:0 8px 32px rgba(26,122,74,.12)}.logo{font-size:1.4rem;font-weight:800;color:#1a7a4a;margin-bottom:.5rem}.logo span{color:#2ecc71}.sub{color:#6b7c70;font-size:.875rem;margin-bottom:2rem}h2{font-size:1.1rem;font-weight:700;margin-bottom:1rem;color:#0d1f15}.check{display:flex;align-items:center;gap:.875rem;padding:.75rem 0;border-bottom:1px solid #f5f5f5}.check:last-child{border-bottom:none}.icon{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.85rem;flex-shrink:0}.ok{background:#e8f5e9;color:#1b5e20}.fail{background:#ffebee;color:#b71c1c}.label{flex:1;font-size:.875rem;font-weight:500}.detail{font-size:.75rem;color:#6b7c70}.overall{margin-top:1.5rem;padding:1rem;border-radius:10px;text-align:center;font-weight:700}.pass{background:#e8f5e9;color:#1b5e20}.err{background:#ffebee;color:#b71c1c}.btn{display:inline-block;margin-top:1rem;padding:.75rem 1.5rem;background:#1a7a4a;color:white;border-radius:8px;text-decoration:none;font-weight:600;font-size:.875rem}</style>
</head><body><div class="card">
<div class="logo">Smart<span>Grade</span></div>
<div class="sub">System Requirements Checker</div>
<h2><i class="fa-solid fa-circle-check" style="margin-right:6px;color:#1a7a4a"></i>Diagnostics</h2>
<?php $allOk=true; foreach($checks as $c):
  if(!$c[1])$allOk=false;
?>
<div class="check">
  <div class="icon <?= $c[1]?'ok':'fail' ?>"><i class="fa-solid fa-<?= $c[1]?'check':'xmark' ?>"></i></div>
  <div class="label"><?= htmlspecialchars($c[0]) ?></div>
  <?php if($c[2]): ?><div class="detail"><?= htmlspecialchars($c[2]) ?></div><?php endif; ?>
</div>
<?php endforeach; ?>
<div class="overall <?= $allOk?'pass':'err' ?>">
  <?= $allOk?'<i class="fa-solid fa-party-horn"></i> All checks passed! SmartGrade is ready.':'<i class="fa-solid fa-triangle-exclamation"></i> Some checks failed. Fix the issues above before continuing.' ?>
</div>
<?php if($allOk): ?>
  <div style="text-align:center"><a href="../pages/login.php" class="btn"><i class="fa-solid fa-right-to-bracket"></i> Go to Login</a></div>
<?php endif; ?>
</div></body></html>
