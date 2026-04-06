<?php
$pageTitle = 'Students — Admin';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');

$db = getDB();
$msg = ''; $msgType = 'success';
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['id'] ?? 0);
    $fullName    = sanitize($_POST['full_name'] ?? '');
    $rfidUid     = sanitize($_POST['rfid_uid'] ?? '');
    $studentIdNo = sanitize($_POST['student_id_no'] ?? '');
    $sectionId   = (int)($_POST['section_id'] ?? 0);
    $parentEmail = sanitize($_POST['parent_email'] ?? '');
    $parentPhone = sanitize($_POST['parent_phone'] ?? '');
    $status      = in_array($_POST['status'] ?? '', ['active','suspended']) ? $_POST['status'] : 'active';

    // Handle photo upload
    $photoName = '';
    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $msg = 'Invalid photo format. Use JPG, PNG, GIF or WEBP.';
            $msgType = 'error';
        } else {
            $photoName = uniqid('student_') . '.' . $ext;
            $uploadDir = UPLOAD_PATH;
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $photoName)) {
                $photoName = '';
                $msg = 'Failed to upload photo.';
                $msgType = 'error';
            }
        }
    }

    // Convert empty optional fields to NULL to avoid UNIQUE constraint conflicts
    $studentIdNo = ($studentIdNo !== '') ? $studentIdNo : null;
    $sectionId   = ($sectionId > 0) ? $sectionId : null;
    $parentEmail = ($parentEmail !== '') ? $parentEmail : null;
    $parentPhone = ($parentPhone !== '') ? $parentPhone : null;

    if (empty($msg)) {
        if ($id > 0) {
            // Update
            if (!empty($photoName)) {
                // Delete old photo
                $old = $db->query("SELECT photo FROM students WHERE id=$id")->fetch_assoc();
                if ($old && !empty($old['photo']) && $old['photo'] !== 'default.png' && file_exists(UPLOAD_PATH . $old['photo'])) {
                    unlink(UPLOAD_PATH . $old['photo']);
                }
                $stmt = $db->prepare("UPDATE students SET full_name=?,rfid_uid=?,student_id_no=?,section_id=?,parent_email=?,parent_phone=?,status=?,photo=? WHERE id=?");
                $stmt->bind_param("ssssssssi", $fullName,$rfidUid,$studentIdNo,$sectionId,$parentEmail,$parentPhone,$status,$photoName,$id);
            } else {
                $stmt = $db->prepare("UPDATE students SET full_name=?,rfid_uid=?,student_id_no=?,section_id=?,parent_email=?,parent_phone=?,status=? WHERE id=?");
                $stmt->bind_param("sssssssi", $fullName,$rfidUid,$studentIdNo,$sectionId,$parentEmail,$parentPhone,$status,$id);
            }
            if ($stmt->execute()) { $msg = 'Student updated successfully.'; $action = 'list'; }
            else { $msg = 'Error: ' . $db->error; $msgType = 'error'; }
        } else {
            // Insert
            $photoFinal = $photoName ?: 'default.png';
            $stmt = $db->prepare("INSERT INTO students (full_name,rfid_uid,student_id_no,section_id,parent_email,parent_phone,status,photo) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param("ssssssss", $fullName,$rfidUid,$studentIdNo,$sectionId,$parentEmail,$parentPhone,$status,$photoFinal);
            if ($stmt->execute()) { $msg = 'Student added successfully.'; $action = 'list'; }
            else { $msg = 'Error: ' . $db->error; $msgType = 'error'; }
        }
    }
}

// Delete
if ($action === 'delete' && $editId > 0) {
    $old = $db->query("SELECT photo FROM students WHERE id=$editId")->fetch_assoc();
    if ($old && !empty($old['photo']) && $old['photo'] !== 'default.png' && file_exists(UPLOAD_PATH . $old['photo'])) {
        unlink(UPLOAD_PATH . $old['photo']);
    }
    $db->query("DELETE FROM students WHERE id=$editId");
    $msg = 'Student deleted.'; $action = 'list';
}

// Fetch sections for dropdown
$sections = $db->query("SELECT id, section_name, grade_level FROM sections ORDER BY section_name");

// Edit: fetch student
$editStudent = null;
if ($action === 'edit' && $editId > 0) {
    $editStudent = $db->query("SELECT * FROM students WHERE id=$editId")->fetch_assoc();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-title">Students</div>
        <div class="page-subtitle">Manage student records and RFID assignments</div>
    </div>
    <?php if ($action === 'list'): ?>
    <a href="?action=add" class="btn btn-primary">+ Add Student</a>
    <?php endif; ?>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType; ?>" data-auto-dismiss><?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Form -->
<div class="card">
    <div class="card-title"><?php echo $action === 'edit' ? 'Edit Student' : 'Add New Student'; ?></div>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo $editStudent['id'] ?? 0; ?>">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" name="full_name" class="form-control" required
                       value="<?php echo htmlspecialchars($editStudent['full_name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">RFID UID *</label>
                <input type="text" name="rfid_uid" class="form-control" required
                       value="<?php echo htmlspecialchars($editStudent['rfid_uid'] ?? ''); ?>"
                       placeholder="e.g. A1B2C3D4">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Student ID Number</label>
                <input type="text" name="student_id_no" class="form-control"
                       value="<?php echo htmlspecialchars($editStudent['student_id_no'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Section</label>
                <select name="section_id" class="form-control">
                    <option value="0">— No Section —</option>
                    <?php $sections->data_seek(0); while ($sec = $sections->fetch_assoc()): ?>
                    <option value="<?php echo $sec['id']; ?>" <?php echo (($editStudent['section_id'] ?? 0) == $sec['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($sec['section_name'] . ' (' . $sec['grade_level'] . ')'); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Parent Email</label>
                <input type="email" name="parent_email" class="form-control"
                       value="<?php echo htmlspecialchars($editStudent['parent_email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Parent Phone</label>
                <input type="text" name="parent_phone" class="form-control"
                       value="<?php echo htmlspecialchars($editStudent['parent_phone'] ?? ''); ?>"
                       placeholder="+639171234567">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="active" <?php echo (($editStudent['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
                    <option value="suspended" <?php echo (($editStudent['status'] ?? '') === 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Photo</label>
                <div class="photo-upload-wrap">
                    <?php
                    $prevPhoto = (!empty($editStudent['photo']) && $editStudent['photo'] !== 'default.png')
                        ? BASE_URL . '/uploads/students/' . rawurlencode($editStudent['photo'])
                        : BASE_URL . '/assets/img/default-student.svg';
                    ?>
                    <img id="photo-preview" src="<?php echo $prevPhoto; ?>" alt="Preview" class="photo-preview">
                    <input type="file" id="photo-file" name="photo" accept="image/*" class="form-control">
                </div>
            </div>
        </div>
        <div style="display:flex;gap:10px;margin-top:8px;">
            <button type="submit" class="btn btn-primary"><?php echo $action === 'edit' ? 'Update Student' : 'Add Student'; ?></button>
            <a href="?action=list" class="btn">Cancel</a>
        </div>
    </form>
</div>
<?php else: ?>
<!-- List -->
<div class="filter-bar">
    <input type="text" id="table-search" class="form-control" placeholder="Search students...">
    <select class="form-control" onchange="filterBySection(this.value)" id="section-filter">
        <option value="">All Sections</option>
        <?php $sections->data_seek(0); while ($sec = $sections->fetch_assoc()): ?>
        <option value="<?php echo $sec['id']; ?>"><?php echo htmlspecialchars($sec['section_name']); ?></option>
        <?php endwhile; ?>
    </select>
    <select class="form-control" onchange="filterByStatus(this.value)">
        <option value="">All Status</option>
        <option value="active">Active</option>
        <option value="suspended">Suspended</option>
    </select>
</div>
<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>Student ID</th>
                <th>RFID UID</th>
                <th>Section</th>
                <th>Parent Contact</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $students = $db->query("
                SELECT s.*, sec.section_name 
                FROM students s 
                LEFT JOIN sections sec ON s.section_id = sec.id 
                ORDER BY s.full_name
            ");
            while ($row = $students->fetch_assoc()):
                $photoUrl = (!empty($row['photo']) && $row['photo'] !== 'default.png')
                    ? BASE_URL . '/uploads/students/' . rawurlencode($row['photo'])
                    : BASE_URL . '/assets/img/default-student.svg';
            ?>
            <tr data-section="<?php echo $row['section_id']; ?>" data-status="<?php echo $row['status']; ?>">
                <td>
                    <div class="student-cell">
                        <img src="<?php echo $photoUrl; ?>" alt="" class="student-thumb"
                             onerror="this.src='<?php echo BASE_URL; ?>/assets/img/default-student.svg'">
                        <div>
                            <div><?php echo htmlspecialchars($row['full_name']); ?></div>
                        </div>
                    </div>
                </td>
                <td class="text-mono text-sm"><?php echo htmlspecialchars($row['student_id_no'] ?? '—'); ?></td>
                <td class="text-mono text-sm"><?php echo htmlspecialchars($row['rfid_uid']); ?></td>
                <td><?php echo htmlspecialchars($row['section_name'] ?? '—'); ?></td>
                <td class="text-sm">
                    <?php echo htmlspecialchars($row['parent_email'] ?? '—'); ?><br>
                    <span class="text-muted"><?php echo htmlspecialchars($row['parent_phone'] ?? ''); ?></span>
                </td>
                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?action=edit&id=<?php echo $row['id']; ?>" class="btn btn-sm">Edit</a>
                        <a href="?action=delete&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger"
                           data-confirm="Delete <?php echo htmlspecialchars($row['full_name']); ?>? This cannot be undone.">Del</a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<script>
function filterBySection(val) {
    document.querySelectorAll('tbody tr').forEach(row => {
        row.style.display = (!val || row.dataset.section == val) ? '' : 'none';
    });
}
function filterByStatus(val) {
    document.querySelectorAll('tbody tr').forEach(row => {
        row.style.display = (!val || row.dataset.status === val) ? '' : 'none';
    });
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
