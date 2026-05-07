<?php
// gérer les médicaments - ajouter, modifier, supprimer, rechercher, imprimer
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/db.php';

require_role('admin');

$feedbackMessage = '';
$feedbackType    = 'success';
$editMedication  = null;

// ajouter un médicament
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_medication'])) {
    $medicationName        = trim($_POST['m_name']   ?? '');
    $medicationDosage      = trim($_POST['m_dosage'] ?? '');
    $medicationUnit        = trim($_POST['m_unit']   ?? '');
    $medicationDescription = trim($_POST['m_desc']   ?? '');

    if ($medicationName) {
        try {
            $dosage = $medicationDosage ?: null;
            $unit   = $medicationUnit   ?: null;
            $desc   = $medicationDescription ?: null;
            $stmt   = $mysqli->prepare(
                'INSERT INTO medicament (name, dosage, unit, description) VALUES (?, ?, ?, ?)'
            );
            $stmt->bind_param('ssss', $medicationName, $dosage, $unit, $desc);
            $stmt->execute();
            $feedbackMessage = 'Medication added successfully.';
        } catch (Exception $e) {
            $feedbackMessage = 'A medication with that name already exists.';
            $feedbackType    = 'error';
        }
    } else {
        $feedbackMessage = 'Medication name is required.';
        $feedbackType    = 'error';
    }
}

// modifier un médicament
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_medication'])) {
    $medicationId          = (int) $_POST['med_id'];
    $medicationName        = trim($_POST['m_name']   ?? '');
    $medicationDosage      = trim($_POST['m_dosage'] ?? '');
    $medicationUnit        = trim($_POST['m_unit']   ?? '');
    $medicationDescription = trim($_POST['m_desc']   ?? '');

    if ($medicationId && $medicationName) {
        try {
            $dosage = $medicationDosage ?: null;
            $unit   = $medicationUnit   ?: null;
            $desc   = $medicationDescription ?: null;
            $stmt   = $mysqli->prepare(
                'UPDATE medicament SET name=?, dosage=?, unit=?, description=? WHERE id=?'
            );
            $stmt->bind_param('ssssi', $medicationName, $dosage, $unit, $desc, $medicationId);
            $stmt->execute();
            $feedbackMessage = 'Medication updated successfully.';
        } catch (Exception $e) {
            $feedbackMessage = 'A medication with that name already exists.';
            $feedbackType    = 'error';
        }
    } else {
        $feedbackMessage = 'Medication name is required.';
        $feedbackType    = 'error';
    }
}

// supprimer un médicament
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_medication'])) {
    $medicationId = (int) $_POST['med_id'];
    if ($medicationId > 0) {
        $stmt = $mysqli->prepare('DELETE FROM medicament WHERE id = ?');
        $stmt->bind_param('i', $medicationId);
        $stmt->execute();
        $feedbackMessage = 'Medication deleted successfully.';
    }
}

// charger formulaire édition si ?edit=ID
$editId = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = $mysqli->prepare('SELECT * FROM medicament WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editMedication = $stmt->get_result()->fetch_assoc();
}

// get tous les médicaments
$result      = $mysqli->query('SELECT * FROM medicament ORDER BY name');
$medications = $result->fetch_all(MYSQLI_ASSOC);

// setup layout
$pageTitle = 'Manage Medications';
$activeNav = 'Medications';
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
<?php if ($editMedication): ?>
<div class="card edit-section no-print" id="edit-form">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-pen"></i> Edit Medication — <?= htmlspecialchars($editMedication['name']) ?></div>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <input type="hidden" name="med_id" value="<?= $editMedication['id'] ?>"/>
            <div class="form-row-2">
                <div class="form-group">
                    <label>Name <span class="required">*</span></label>
                    <input type="text" name="m_name" value="<?= htmlspecialchars($editMedication['name']) ?>" required/>
                </div>
                <div class="form-group">
                    <label>Dosage</label>
                    <input type="text" name="m_dosage" value="<?= htmlspecialchars($editMedication['dosage'] ?? '') ?>" placeholder="ex: 500"/>
                </div>
                <div class="form-group">
                    <label>Unit</label>
                    <select name="m_unit">
                        <option value="">-- No unit --</option>
                        <?php foreach (['mg','g','ml','UI','mcg','%'] as $unit): ?>
                            <option <?= ($editMedication['unit'] === $unit) ? 'selected' : '' ?>><?= $unit ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full-col">
                    <label>Description</label>
                    <textarea name="m_desc" rows="2" placeholder="Description courte du médicament…"><?= htmlspecialchars($editMedication['description'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="edit_medication" class="btn btn-primary">
                    <i class="fas fa-floppy-disk"></i> Save Changes
                </button>
                <a href="<?= BASE_URL ?>/pages/admin/medications.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- liste des médicaments -->
<div class="card" id="med-list">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-pills"></i> Medications List</div>
        <div class="card-meta no-print">
            <span class="record-count"><?= count($medications) ?> medication(s)</span>
            <button class="btn btn-sm btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Print List
            </button>
        </div>
    </div>
    <div class="print-header">
        <h2>Shaynar Clinic — Medications List</h2>
        <p>Printed on <?= date('d/m/Y H:i') ?></p>
    </div>
    <div class="search-bar no-print">
        <i class="fas fa-search"></i>
        <input type="text" id="medicationSearch" placeholder="Search by name, dosage or description…"
               oninput="filterTable('medicationSearch','medicationsTable')"/>
    </div>
    <div class="table-wrap">
        <table id="medicationsTable">
            <thead>
                <tr>
                    <th>#</th><th>Name</th><th>Dosage</th><th>Unit</th><th>Description</th><th>Added</th><th class="no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($medications)): ?>
                    <tr class="empty-row"><td colspan="7"><i class="fas fa-pills"></i>No medications in the catalogue yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($medications as $medication): ?>
                    <tr>
                        <td class="td-id">#<?= $medication['id'] ?></td>
                        <td class="td-bold"><?= htmlspecialchars($medication['name']) ?></td>
                        <td><?= htmlspecialchars($medication['dosage'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($medication['unit']   ?? '—') ?></td>
                        <td class="td-desc"><?= htmlspecialchars($medication['description'] ?? '—') ?></td>
                        <td class="td-muted"><?= date('d/m/Y', strtotime($medication['created_at'])) ?></td>
                        <td class="td-actions no-print">
                            <a href="?edit=<?= $medication['id'] ?>#edit-form" class="btn btn-sm btn-primary">
                                <i class="fas fa-pen"></i> Edit
                            </a>
                            <form method="POST" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($medication['name'])) ?>?');" style="margin:0">
                                <input type="hidden" name="med_id" value="<?= $medication['id'] ?>"/>
                                <button type="submit" name="delete_medication" class="btn btn-sm btn-danger">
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

<!-- formulaire ajout médicament -->
<div class="card no-print" id="add-medication">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-plus-circle"></i> Add New Medication</div>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <div class="form-row-2">
                <div class="form-group">
                    <label>Name <span class="required">*</span></label>
                    <input type="text" name="m_name" placeholder="ex: Paracétamol" required/>
                </div>
                <div class="form-group">
                    <label>Dosage</label>
                    <input type="text" name="m_dosage" placeholder="ex: 500"/>
                </div>
                <div class="form-group">
                    <label>Unit</label>
                    <select name="m_unit">
                        <option value="">-- No unit --</option>
                        <option>mg</option><option>g</option><option>ml</option>
                        <option>UI</option><option>mcg</option><option>%</option>
                    </select>
                </div>
                <div class="form-group full-col">
                    <label>Description</label>
                    <textarea name="m_desc" rows="2" placeholder="Description courte ou indications…"></textarea>
                </div>
            </div>
            <button type="submit" name="add_medication" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Add Medication
            </button>
        </form>
    </div>
</div>

<?php layout_close(); ?>
