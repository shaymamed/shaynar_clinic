<?php
// admin dashboard - gérer les rendez-vous et les utilisateurs
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/db.php';

require_role('admin');

$feedbackMessage = '';
$feedbackType    = 'success';

// supprimer un rendez-vous
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_appointment'])) {
    $appointmentId = (int) $_POST['appointment_id'];
    if ($appointmentId > 0) {
        $stmt = $mysqli->prepare('DELETE FROM rendez_vous WHERE id = ?');
        $stmt->bind_param('i', $appointmentId);
        $stmt->execute();
        $feedbackMessage = 'Appointment deleted successfully.';
    }
}

// supprimer un utilisateur (cascade supprime tout ce qui est lié)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $targetUserId = (int) $_POST['user_id'];
    if ($targetUserId > 0 && $targetUserId !== current_user_id()) {
        $stmt = $mysqli->prepare('DELETE FROM users WHERE id = ?');
        $stmt->bind_param('i', $targetUserId);
        $stmt->execute();
        $feedbackMessage = 'User and all related records deleted successfully.';
    } else {
        $feedbackMessage = 'You cannot delete your own account.';
        $feedbackType    = 'error';
    }
}

// get tous les rendez-vous avec les noms patient et médecin
// echo count($appointments); // test - a enlever
$result       = $mysqli->query("
    SELECT r.id, r.appointment_date, r.status,
           p.first_name AS patientFirstName, p.last_name AS patientLastName,
           m.first_name AS doctorFirstName,  m.last_name AS doctorLastName
    FROM rendez_vous r
    JOIN patient p ON r.patient_id = p.id
    JOIN medecin m ON r.medecin_id = m.id
    ORDER BY r.appointment_date DESC
");
$appointments = $result->fetch_all(MYSQLI_ASSOC);

// get tous les utilisateurs sauf l'admin connecté
$adminId  = current_user_id();
$stmt     = $mysqli->prepare('SELECT id, email, role FROM users WHERE id != ? ORDER BY role, email');
$stmt->bind_param('i', $adminId);
$stmt->execute();
$allUsers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// compteurs pour les stat cards
$pendingCount   = count(array_filter($appointments, fn($a) => $a['status'] === 'pending'));
$confirmedCount = count(array_filter($appointments, fn($a) => $a['status'] === 'confirmed'));
$doctorCount    = count(array_filter($allUsers,     fn($u) => $u['role']   === 'doctor'));
$patientCount   = count(array_filter($allUsers,     fn($u) => $u['role']   === 'patient'));

// setup du layout
$pageTitle = 'Admin Dashboard';
$activeNav = 'Dashboard';
$navItems  = [
    ['icon' => 'fas fa-gauge',         'label' => 'Dashboard',    'href' => BASE_URL . '/pages/admin/dashboard.php'],
    ['icon' => 'fas fa-user-doctor',   'label' => 'Doctors',      'href' => BASE_URL . '/pages/admin/doctors.php'],
    ['icon' => 'fas fa-users',         'label' => 'Patients',     'href' => BASE_URL . '/pages/admin/patients.php'],
    ['icon' => 'fas fa-pills',         'label' => 'Medications',  'href' => BASE_URL . '/pages/admin/medications.php'],
    ['icon' => 'fas fa-calendar-days', 'label' => 'Appointments', 'href' => '#appointments'],
];

require_once __DIR__ . '/../../includes/layout.php';
?>

<?php if ($feedbackMessage): ?>
    <div class="alert alert-<?= $feedbackType === 'error' ? 'error' : 'success' ?>">
        <i class="fas fa-<?= $feedbackType === 'error' ? 'circle-exclamation' : 'circle-check' ?>"></i>
        <?= htmlspecialchars($feedbackMessage) ?>
    </div>
<?php endif; ?>

<!-- stat cards -->
<div class="stats-row">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-calendar-days"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= count($appointments) ?></div>
            <div class="stat-label">Total Appointments</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $pendingCount ?></div>
            <div class="stat-label">Pending</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $confirmedCount ?></div>
            <div class="stat-label">Confirmed</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-user-doctor"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $doctorCount ?></div>
            <div class="stat-label">Doctors</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $patientCount ?></div>
            <div class="stat-label">Patients</div>
        </div>
    </div>
</div>

<!-- liens rapides vers les autres pages -->
<div class="stats-row">
    <a href="<?= BASE_URL ?>/pages/admin/doctors.php" class="stat-card quick-link-card">
        <div class="stat-icon blue"><i class="fas fa-user-doctor"></i></div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:15px">Manage Doctors</div>
            <div class="stat-label">Add, Edit, Search, Print</div>
        </div>
    </a>
    <a href="<?= BASE_URL ?>/pages/admin/patients.php" class="stat-card quick-link-card">
        <div class="stat-icon green"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:15px">Manage Patients</div>
            <div class="stat-label">Add, Edit, Search, Print</div>
        </div>
    </a>
    <a href="<?= BASE_URL ?>/pages/admin/medications.php" class="stat-card quick-link-card">
        <div class="stat-icon orange"><i class="fas fa-pills"></i></div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:15px">Manage Medications</div>
            <div class="stat-label">Add, Edit, Search, Print</div>
        </div>
    </a>
</div>

<!-- tableau des rendez-vous -->
<div class="card" id="appointments">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-calendar-days"></i> Manage Appointments</div>
        <div class="card-meta no-print">
            <span class="record-count"><?= count($appointments) ?> total</span>
            <button class="btn btn-sm btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
    </div>
    <div class="print-header">
        <h2>Shaynar Clinic — Appointments List</h2>
        <p>Printed on <?= date('d/m/Y H:i') ?></p>
    </div>
    <div class="search-bar no-print">
        <i class="fas fa-search"></i>
        <input type="text" id="appointmentSearch" placeholder="Search by patient, doctor or status…"
               oninput="filterTable('appointmentSearch','appointmentsTable')"/>
    </div>
    <div class="table-wrap">
        <table id="appointmentsTable">
            <thead>
                <tr>
                    <th>#</th><th>Date &amp; Time</th><th>Patient</th><th>Doctor</th><th>Status</th><th class="no-print">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($appointments)): ?>
                    <tr class="empty-row"><td colspan="6"><i class="fas fa-inbox"></i>No appointments found.</td></tr>
                <?php else: ?>
                    <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td class="td-id">#<?= $appointment['id'] ?></td>
                        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($appointment['appointment_date']))) ?></td>
                        <td><?= htmlspecialchars($appointment['patientFirstName'] . ' ' . $appointment['patientLastName']) ?></td>
                        <td>Dr. <?= htmlspecialchars($appointment['doctorFirstName'] . ' ' . $appointment['doctorLastName']) ?></td>
                        <td><span class="badge badge-<?= htmlspecialchars($appointment['status']) ?>"><?= htmlspecialchars(ucfirst($appointment['status'])) ?></span></td>
                        <td class="no-print">
                            <form method="POST" onsubmit="return confirm('Delete this appointment?');" style="margin:0">
                                <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>"/>
                                <button type="submit" name="delete_appointment" class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php layout_close(); ?>
