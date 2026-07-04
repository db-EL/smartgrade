<?php
// ============================================================
// FILE: includes/head.php
// Shared <head> meta tags, fonts & FA — include in every page
// Usage: include '../includes/head.php'; (from pages/)
//        include 'includes/head.php';   (from root)
// ============================================================
$pageTitle    = $pageTitle    ?? 'SmartGrade';
$pageDesc     = $pageDesc     ?? 'Smart Academic Result Grading System';
$assetBase    = $assetBase    ?? '../';   // pages/ need ../
?>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0,viewport-fit=cover"/>
<meta name="description" content="<?= htmlspecialchars($pageDesc) ?>"/>
<meta name="theme-color" content="#1a7a4a"/>
<title><?= htmlspecialchars($pageTitle) ?> — SmartGrade</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous"/>
<link rel="stylesheet" href="<?= $assetBase ?>css/main.css"/>
