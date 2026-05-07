<?php
// gérer les patients - ajouter, modifier, supprimer, rechercher, imprimer
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/db.php';

require_role('admin');

$feedbackMessage = '';
$feedbackType    = 'success';
$editPatient     = null;

// ajouter un nouveau patient
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_patient'])) {
    $patientEmail     = trim($_POST['p_email'] ?? '');
    $patientPassword  =      $_POST['p_pass']  ?? '';
    $patientFirstName = trim($_POST['p_fname'] ?? '');
    $patientLastName  = trim($_POST['p_lname'] ?? '');
    $patientDob       =      $_POST['p_dob']   ?? '';
    $patientPhone     = trim($_POST['p_phone'] ?? '');
    $patientBlood     = trim($_POST['p_blood'] ?? '');

    if ($patientEmail && $patientPassword && $patientFirstName && $patientLastName) {
        $check = $mysqli->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->bind_param('s', $patientEmail);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $feedbackMessage = 'A user with that email already exists.';
            $feedbackType    = 'error';
        } else {
            try {
                // même logique que pour les médecins - transaction sur 2 tables
                $mysqli->begin_transaction();

                $hashedPassword = password_hash($patientPassword, PASSWORD_BCRYPT);
                $role = 'patient';
                $stmt = $mysqli->prepare('INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $patientEmail, $hashedPassword, $role);
                $stmt->execute();
                $newPatientId = $mysqli->insert_id;

                $dobValue = $patientDob ?: null;
                $stmt2 = $mysqli->prepare(
                    'INSERT INTO patient (id, first_name, last_name, date_of_birth, phone, blood_type)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt2->bind_param('isssss', $newPatientId, $patientFirstName, $patientLastName, $dobValue, $patientPhone, $patientBlood);
                $stmt2->execute();

                $mysqli->commit();
                $feedbackMessage = 'Patient account created successfully.';
            } catch (Exception $e) {
                $mysqli->rollback();
                $feedbackMessage = 'Failed to create patient account.';
                $feedbackType    = 'error';
            }
        }
    } else {
        $feedbackMessage = 'First name, last name, email and password are required.';
        $feedbackType    = 'error';
    }
}

// modifier un patient
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_patient'])) {
    $patientId        = (int) $_POST['patient_id'];
    $patientFirstName = trim($_POST['p_fname'] ?? '');
    $patientLastName  = trim($_POST['p_lname'] ?? '');
    $patientDob       =      $_POST['p_dob']   ?? '';
    $patientPhone     = trim($_POST['p_phone'] ?? '');
    $patientBlood     = trim($_POST['p_blood'] ?? '');
    $patientEmail     = trim($_POST['p_email'] ?? '');

    if ($patientId && $patientFirstName && $patientLastName) {
        try {
            $dobValue = $patientDob ?: null;
            $stmt = $mysqli->prepare(
                'UPDATE patient SET first_name=?, last_name=?, date_of_birth=?, phone=?, blood_type=? WHERE id=?'
            );
            $stmt->bind_param('sssssi', $patientFirstName, $patientLastName, $dobValue, $patientPhone, $patientBlood, $patientId);
            $stmt->execute();

            if ($patientEmail) {
                $stmt2 = $mysqli->prepare('UPDATE users SET email=? WHERE id=?');
                $stmt2->bind_param('si', $patientEmail, $patientId);
                $stmt2->execute();
            }
            $feedbackMessage = 'Patient updated successfully.';
        } catch (Exception $e) {
            $feedbackMessage = 'Failed to update patient.';
            $feedbackType    = 'error';
        }
    } else {
        $feedbackMessage = 'First name and last name are required.';
        $feedbackType    = 'error';
    }
}

// supprimer un patient
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_patient'])) {
    $patientId = (int) $_POST['patient_id'];
    if ($patientId > 0) {
        $stmt = $mysqli->prepare('DELETE FROM users WHERE id = ?');
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        $feedbackMessage = 'Patient deleted successfully.';
    }
}

// charger formulaire édition si ?edit=ID
$editId = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = $mysqli->prepare(
        'SELECT p.*, u.email FROM patient p JOIN users u ON u.id=p.id WHERE p.id=? LIMIT 1'
    );
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editPatient = $stmt->get_result()->fetch_assoc();
}

// get tous les patients
$result   = $mysqli->query("
    SELECT p.id, p.first_name, p.last_name, p.date_of_birth, p.phone, p.blood_type, p.created_at, u.email
    FROM patient p JOIN users u ON u.id = p.id
    ORDER BY p.last_name, p.first_name
");
$patients = $result->fetch_all(MYSQLI_ASSOC);

// setup layout
$pageTitle = 'Manage Patients';
$activeNav = 'Patients';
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

<!-- formulaire d'édition -->
<?php if ($editPatient): ?>
<div class="card edit-section no-print" id="edit-form">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-user-pen"></i> Edit Patient — <?= htmlspecialchars($editPatient['first_name'] . ' ' . $editPatient['last_name']) ?></div>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <input type="hidden" name="patient_id" value="<?= $editPatient['id'] ?>"/>
            <div class="form-row-2">
                <div class="form-group">
                    <label>First Name <span class="required">*</span></label>
                    <input type="text" name="p_fname" value="<?= htmlspecialchars($editPatient['first_name']) ?>" required/>
                </div>
                <div class="form-group">
                    <label>Last Name <span class="required">*</span></label>
                    <input type="text" name="p_lname" value="<?= htmlspecialchars($editPatient['last_name']) ?>" required/>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="p_email" value="<?= htmlspecialchars($editPatient['email']) ?>"/>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="p_phone" value="<?= htmlspecialchars($editPatient['phone'] ?? '') ?>" placeholder="ex: 0660 111 222"/>
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="p_dob" value="<?= htmlspecialchars($editPatient['date_of_birth'] ?? '') ?>"/>
                </div>
                <div class="form-group">
                    <label>Blood Type</label>
                    <select name="p_blood">
                        <option value="">-- Unknown --</option>
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bloodType): ?>
                            <option <?= ($editPatient['blood_type'] === $bloodType) ? 'selected' : '' ?>><?= $bloodType ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="edit_patient" class="btn btn-primary">
                    <i class="fas fa-floppy-disk"></i> Save Changes
                </button>
                <a href="<?= BASE_URL ?>/pages/admin/patients.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- liste des patients -->
<div class="card" id="patients-list">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-users"></i> Patients List</div>
        <div class="card-meta no-print">
            <span class="record-count"><?= count($patients) ?> patient(s)</span>
            <button class="btn btn-sm btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Print List
            </button>
        </div>
    </div>
    <div class="print-header">
        <h2>Shaynar Clinic — Patients List</h2>
        <p>Printed on <?= date('d/m/Y H:i') ?></p>
    </div>
    <div class="search-bar no-print">
        <i class="fas fa-search"></i>
        <input type="text" id="patientSearch" placeholder="Search by name, email or blood type…"
               oninput="filterTable('patientSearch','patientsTable')"/>
    </div>
    <div class="table-wrap">
        <table id="patientsTable">
            <thead>
                <tr>
                    <th>#</th><th>Full Name</th><th>Email</th><th>Date of Birth</th><th>Phone</th><th>Blood Type</th><th>Registered</th><th class="no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($patients)): ?>
                    <tr class="empty-row"><td colspan="8"><i class="fas fa-user-slash"></i>No patients registered yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($patients as $patient): ?>
                    <tr>
                        <td class="td-id">#<?= $patient['id'] ?></td>
                        <td class="td-bold"><?= htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']) ?></td>
                        <td><?= htmlspecialchars($patient['email']) ?></td>
                        <td><?= htmlspecialchars($patient['date_of_birth'] ? date('d/m/Y', strtotime($patient['date_of_birth'])) : '—') ?></td>
                        <td><?= htmlspecialchars($patient['phone'] ?: '—') ?></td>
                        <td>
                            <?php if ($patient['blood_type']): ?>
                                <span class="badge badge-pending"><?= htmlspecialchars($patient['blood_type']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="td-muted"><?= date('d/m/Y', strtotime($patient['created_at'])) ?></td>
                        <td class="td-actions no-print">
                            <a href="?edit=<?= $patient['id'] ?>#edit-form" class="btn btn-sm btn-primary">
                                <i class="fas fa-pen"></i> Edit
                            </a>
                            <form method="POST" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($patient['first_name'].' '.$patient['last_name'])) ?> and all their records?');" style="margin:0">
                                <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>"/>
                                <button type="submit" name="delete_patient" class="btn btn-sm btn-danger">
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

<!-- formulaire ajout patient -->
<div class="card no-print" id="add-patient">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-user-plus"></i> Add New Patient</div>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <div class="form-row-2">
                <div class="form-group">
                    <label>First Name <span class="required">*</span></label>
                    <input type="text" name="p_fname" placeholder="Amira" required/>
                </div>
                <div class="form-group">
                    <label>Last Name <span class="required">*</span></label>
                    <input type="text" name="p_lname" placeholder="Benali" required/>
                </div>
                <div class="form-group">
                    <label>Email Address <span class="required">*</span></label>
                    <input type="email" name="p_email" placeholder="patient@mail.com" required/>
                </div>
                <div class="form-group">
                    <label>Password <span class="required">*</span></label>
                    <input type="password" name="p_pass" placeholder="Temporary password" required/>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="p_phone" placeholder="ex: 0660 111 222"/>
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="p_dob"/>
                </div>
                <div class="form-group">
                    <label>Blood Type</label>
                    <select name="p_blood">
                        <option value="">-- Unknown --</option>
                        <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
                        <option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
                    </select>
                </div>
            </div>
            <button type="submit" name="add_patient" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Create Patient Account
            </button>
        </form>
    </div>
</div>

<?php layout_close(); ?>
