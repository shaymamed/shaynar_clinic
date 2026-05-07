<?php
// layout.php - sidebar + topbar partagés entre tous les dashboards
// variables attendues avant d'inclure ce fichier:
//   $pageTitle  - titre de la page
//   $navItems   - liens du menu
//   $activeNav  - label du lien actif

require_once __DIR__ . '/db.php';

// récupérer le nom selon le role
$currentUserId = current_user_id();
$currentRole   = current_role();
$displayName   = '';

if ($currentRole === 'admin') {
    $displayName = 'Administrator';
} elseif ($currentRole === 'doctor') {
    $stmt = $mysqli->prepare('SELECT first_name, last_name FROM medecin WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $currentUserId);
    $stmt->execute();
    $doctorRow   = $stmt->get_result()->fetch_assoc();
    $displayName = $doctorRow ? 'Dr. ' . $doctorRow['first_name'] . ' ' . $doctorRow['last_name'] : 'Doctor';
} elseif ($currentRole === 'patient') {
    $stmt = $mysqli->prepare('SELECT first_name, last_name FROM patient WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $currentUserId);
    $stmt->execute();
    $patientRow  = $stmt->get_result()->fetch_assoc();
    $displayName = $patientRow ? $patientRow['first_name'] . ' ' . $patientRow['last_name'] : 'Patient';
}

// initiales pour l'avatar
$nameParts = explode(' ', trim($displayName));
$initials   = strtoupper(
    (isset($nameParts[0]) ? mb_substr($nameParts[0], 0, 1) : '') .
    (isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : '')
);

$logoutUrl = BASE_URL . '/pages/auth/login.php?action=logout';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="description" content="Shaynar Clinic — Online portal for doctors, patients and administrators."/>
    <title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> &mdash; Shaynar Clinic</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body>
<div class="dashboard-wrap">

    <!-- sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon"><i class="fas fa-heart-pulse"></i></div>
            <div class="sidebar-brand-text">
                ShaynarClinic
                <span><?= htmlspecialchars(ucfirst($currentRole ?? '')) ?> Portal</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-label">Navigation</div>
            <?php foreach ($navItems as $navItem): ?>
                <a href="<?= htmlspecialchars($navItem['href']) ?>"
                   class="nav-link <?= ($activeNav === $navItem['label']) ? 'active' : '' ?>">
                    <i class="<?= htmlspecialchars($navItem['icon']) ?>"></i>
                    <?= htmlspecialchars($navItem['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="sidebar-avatar"><?= htmlspecialchars($initials) ?></div>
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name"><?= htmlspecialchars($displayName) ?></div>
                    <span class="sidebar-user-role"><?= htmlspecialchars(ucfirst($currentRole ?? '')) ?></span>
                </div>
            </div>
            <a href="<?= $logoutUrl ?>" class="logout-btn">
                <i class="fas fa-right-from-bracket"></i> Sign Out
            </a>
        </div>
    </aside>

    <!-- contenu principal -->
    <div class="main-content">
        <div class="topbar">
            <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></div>
            <div class="topbar-meta">
                <i class="fas fa-calendar-day"></i>
                <?= date('l, F j, Y') ?>
            </div>
        </div>
        <div class="page-body">
<?php
// j'ai fait une fonction pour fermer le html à la fin
// parce que le layout ouvre des divs qui doivent être fermées dans chaque page
function layout_close(): void {
    echo '<script src="' . BASE_URL . '/assets/js/dashboard.js"></script>';
    echo '</div></div></div></body></html>';
}
