<?php
// gérer les médecins - ajouter, modifier, supprimer, rechercher, imprimer
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/db.php';

require_role('admin');

$feedbackMessage = '';
$feedbackType    = 'success';
$editDoctor      = null;

// ajouter un nouveau médecin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_doctor'])) {
    $doctorEmail     = trim($_POST['d_email']    ?? '');
    $doctorPassword  =      $_POST['d_password'] ?? '';
    $doctorFirstName = trim($_POST['d_fname']    ?? '');
    $doctorLastName  = trim($_POST['d_lname']    ?? '');
    $doctorSpecialty = trim($_POST['d_specialty']?? '');
    $doctorPhone     = trim($_POST['d_phone']    ?? '');

    if ($doctorEmail && $doctorPassword && $doctorFirstName && $doctorLastName && $doctorSpecialty) {
        // vérifier si l'email existe déjà
        $check = $mysqli->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->bind_param('s', $doctorEmail);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $feedbackMessage = 'A user with that email already exists.';
            $feedbackType    = 'error';
        } else {
            try {
                // transaction pour insérer dans users et medecin en même temps
                $mysqli->begin_transaction();

                $hashedPassword = password_hash($doctorPassword, PASSWORD_BCRYPT);
                $role = 'doctor';
                $stmt = $mysqli->prepare('INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $doctorEmail, $hashedPassword, $role);
                $stmt->execute();
                $newDoctorId = $mysqli->insert_id;

                $stmt2 = $mysqli->prepare('INSERT INTO medecin (id, first_name, last_name, specialty, phone) VALUES (?, ?, ?, ?, ?)');
                $stmt2->bind_param('issss', $newDoctorId, $doctorFirstName, $doctorLastName, $doctorSpecialty, $doctorPhone);
                $stmt2->execute();

                $mysqli->commit();
                $feedbackMessage = 'Doctor account created successfully.';
            } catch (Exception $e) {
                $mysqli->rollback();
                $feedbackMessage = 'Failed to create doctor account.';
                $feedbackType    = 'error';
            }
        }
    } else {
        $feedbackMessage = 'First name, last name, email, password and specialty are required.';
        $feedbackType    = 'error';
    }
}

// modifier un médecin existant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_doctor'])) {
    $doctorId        = (int) $_POST['doctor_id'];
    $doctorFirstName = trim($_POST['d_fname']     ?? '');
    $doctorLastName  = trim($_POST['d_lname']     ?? '');
    $doctorSpecialty = trim($_POST['d_specialty'] ?? '');
    $doctorPhone     = trim($_POST['d_phone']     ?? '');
    $doctorEmail     = trim($_POST['d_email']     ?? '');

    if ($doctorId && $doctorFirstName && $doctorLastName && $doctorSpecialty) {
        try {
            $stmt = $mysqli->prepare('UPDATE medecin SET first_name=?, last_name=?, specialty=?, phone=? WHERE id=?');
            $stmt->bind_param('ssssi', $doctorFirstName, $doctorLastName, $doctorSpecialty, $doctorPhone, $doctorId);
            $stmt->execute();
            if ($doctorEmail) {
                $stmt2 = $mysqli->prepare('UPDATE users SET email=? WHERE id=?');
                $stmt2->bind_param('si', $doctorEmail, $doctorId);
                $stmt2->execute();
            }
            $feedbackMessage = 'Doctor updated successfully.';
        } catch (Exception $e) {
            $feedbackMessage = 'Failed to update doctor (email may already be in use).';
            $feedbackType    = 'error';
        }
    } else {
        $feedbackMessage = 'First name, last name and specialty are required.';
        $feedbackType    = 'error';
    }
}

// supprimer un médecin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_doctor'])) {
    $doctorId = (int) $_POST['doctor_id'];
    if ($doctorId > 0) {
        // la suppression dans users va cascader vers medecin et rendez_vous
        $stmt = $mysqli->prepare('DELETE FROM users WHERE id = ?');
        $stmt->bind_param('i', $doctorId);
        $stmt->execute();
        $feedbackMessage = 'Doctor deleted successfully.';
    }
}

// charger le formulaire d'édition si ?edit=ID dans l'URL
$editId = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = $mysqli->prepare('SELECT m.*, u.email FROM medecin m JOIN users u ON u.id=m.id WHERE m.id=? LIMIT 1');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editDoctor = $stmt->get_result()->fetch_assoc();
}

// get tous les médecins
$result  = $mysqli->query("
    SELECT m.id, m.first_name, m.last_name, m.specialty, m.phone, m.created_at, u.email
    FROM medecin m JOIN users u ON u.id = m.id
    ORDER BY m.last_name, m.first_name
");
$doctors = $result->fetch_all(MYSQLI_ASSOC);

// setup layout
$pageTitle = 'Manage Doctors';
$activeNav = 'Doctors';
$navItems  = [
    ['icon' => 'fas fa-gauge',         'label' => 'Dashboard',    'href' => BASE_URL . '/pages/admin/dashboard.php'],
    ['icon' => 'fas fa-user-doctor',   'label' => 'Doctors',      'href' => BASE_URL . '/pages/admin/doctors.php'],
    ['icon' => 'fas fa-users',         'label' => 'Patients',     'href' => BASE_URL . '/pages/admin/patients.php'],
    ['icon' => 'fas fa-pills',         'label' => 'Medications',  'href' => BASE_URL . '/pages/admin/medications.php'],
    ['icon' => 'fas fa-calendar-days', 'label' => 'Appointments', 'href' => BASE_URL . '/pages/admin/dashboard.php#appointments'],
];

require_once __DIR__ . '/../../includes/layout.php';
?>

<?php if ($feedbackMessage): ?>
<div class="alert alert-<?= $feedbackType === 'error' ? 'error' : 'success' ?>">
    <i class="fas fa-<?= $feedbackType === 'error' ? 'circle-exclamation' : 'circle-check' ?>"></i>
    <?= htmlspecialchars($feedbackMessage) ?>
</div>
<?php endif; ?>

<!-- formulaire d'édition (affiché si ?edit=ID) -->
<?php if ($editDoctor): ?>
<div class="card edit-section no-print" id="edit-form">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-user-pen"></i> Edit Doctor — Dr. <?= htmlspecialchars($editDoctor['first_name'] . ' ' . $editDoctor['last_name']) ?></div>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <input type="hidden" name="doctor_id" value="<?= $editDoctor['id'] ?>"/>
            <div class="form-row-2">
                <div class="form-group">
                    <label>First Name <span class="required">*</span></label>
                    <input type="text" name="d_fname" value="<?= htmlspecialchars($editDoctor['first_name']) ?>" required/>
                </div>
                <div class="form-group">
                    <label>Last Name <span class="required">*</span></label>
                    <input type="text" name="d_lname" value="<?= htmlspecialchars($editDoctor['last_name']) ?>" required/>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="d_email" value="<?= htmlspecialchars($editDoctor['email']) ?>"/>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="d_phone" value="<?= htmlspecialchars($editDoctor['phone'] ?? '') ?>" placeholder="ex: 0550 123 456"/>
                </div>
                <div class="form-group">
                    <label>Specialty <span class="required">*</span></label>
                    <select name="d_specialty" required>
                        <?php foreach (['Cardiology','Neurology','Pediatrics','General Medicine','Dermatology','Orthopedics','Ophthalmology','Psychiatry'] as $specialty): ?>
                            <option <?= $editDoctor['specialty'] === $specialty ? 'selected' : '' ?>><?= $specialty ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="edit_doctor" class="btn btn-primary">
                    <i class="fas fa-floppy-disk"></i> Save Changes
                </button>
                <a href="<?= BASE_URL ?>/pages/admin/doctors.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- liste des médecins -->
<div class="card" id="doctors-list">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-user-doctor"></i> Doctors List</div>
        <div class="card-meta no-print">
            <span class="record-count"><?= count($doctors) ?> doctor(s)</span>
            <button class="btn btn-sm btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Print List
            </button>
        </div>
    </div>
    <div class="print-header">
        <h2>Shaynar Clinic — Doctors List</h2>
        <p>Printed on <?= date('d/m/Y H:i') ?></p>
    </div>
    <div class="search-bar no-print">
        <i class="fas fa-search"></i>
        <input type="text" id="doctorSearch" placeholder="Search by name, specialty or email…"
               oninput="filterTable('doctorSearch','doctorsTable')"/>
    </div>
    <div class="table-wrap">
        <table id="doctorsTable">
            <thead>
                <tr>
                    <th>#</th><th>Full Name</th><th>Specialty</th><th>Email</th><th>Phone</th><th>Registered</th><th class="no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($doctors)): ?>
                    <tr class="empty-row"><td colspan="7"><i class="fas fa-user-slash"></i>No doctors registered yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($doctors as $doctor): ?>
                    <tr>
                        <td class="td-id">#<?= $doctor['id'] ?></td>
                        <td class="td-bold">Dr. <?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']) ?></td>
                        <td><span class="badge badge-confirmed"><?= htmlspecialchars($doctor['specialty']) ?></span></td>
                        <td><?= htmlspecialchars($doctor['email']) ?></td>
                        <td><?= htmlspecialchars($doctor['phone'] ?: '—') ?></td>
                        <td class="td-muted"><?= date('d/m/Y', strtotime($doctor['created_at'])) ?></td>
                        <td class="td-actions no-print">
                            <a href="?edit=<?= $doctor['id'] ?>#edit-form" class="btn btn-sm btn-primary">
                                <i class="fas fa-pen"></i> Edit
                            </a>
                            <form method="POST" onsubmit="return confirm('Delete Dr. <?= htmlspecialchars(addslashes($doctor['first_name'].' '.$doctor['last_name'])) ?> and all related records?');" style="margin:0">
                                <input type="hidden" name="doctor_id" value="<?= $doctor['id'] ?>"/>
                                <button type="submit" name="delete_doctor" class="btn btn-sm btn-danger">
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

<!-- formulaire ajout médecin -->
<div class="card no-print" id="add-doctor">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-user-plus"></i> Add New Doctor</div>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <div class="form-row-2">
                <div class="form-group">
                    <label>First Name <span class="required">*</span></label>
                    <input type="text" name="d_fname" placeholder="Karim" required/>
                </div>
                <div class="form-group">
                    <label>Last Name <span class="required">*</span></label>
                    <input type="text" name="d_lname" placeholder="Belkadi" required/>
                </div>
                <div class="form-group">
                    <label>Email Address <span class="required">*</span></label>
                    <input type="email" name="d_email" placeholder="dr.nom@shaynar.dz" required/>
                </div>
                <div class="form-group">
                    <label>Password <span class="required">*</span></label>
                    <input type="password" name="d_password" placeholder="Temporary password" required/>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="d_phone" placeholder="ex: 0550 123 456"/>
                </div>
                <div class="form-group">
                    <label>Specialty <span class="required">*</span></label>
                    <select name="d_specialty" required>
                        <option value="">-- Select Specialty --</option>
                        <option>Cardiology</option><option>Neurology</option>
                        <option>Pediatrics</option><option>General Medicine</option>
                        <option>Dermatology</option><option>Orthopedics</option>
                        <option>Ophthalmology</option><option>Psychiatry</option>
                    </select>
                </div>
            </div>
            <button type="submit" name="add_doctor" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Create Doctor Account
            </button>
        </form>
    </div>
</div>

<?php layout_close(); ?>
