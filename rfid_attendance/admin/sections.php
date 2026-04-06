<?php
$pageTitle = 'Sections — Admin';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');

$db = getDB();
$msg = ''; $msgType = 'success';
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['id'] ?? 0);
    $sectionName = sanitize($_POST['section_name'] ?? '');
    $gradeLevel  = sanitize($_POST['grade_level'] ?? '');
    $teacherId   = (int)($_POST['teacher_id'] ?? 0) ?: null;

    if ($id > 0) {
        $stmt = $db->prepare("UPDATE sections SET section_name=?,grade_level=?,teacher_id=? WHERE id=?");
        $stmt->bind_param("ssii", $sectionName,$gradeLevel,$teacherId,$id);
    } else {
        $stmt = $db->prepare("INSERT INTO sections (section_name,grade_level,teacher_id) VALUES (?,?,?)");
        $stmt->bind_param("ssi", $sectionName,$gradeLevel,$teacherId);
    }
    if ($stmt->execute()) { $msg = 'Section saved.'; $action = 'list'; }
    else { $msg = $db->error; $msgType = 'error'; }
}

if ($action === 'delete' && $editId > 0) {
    $db->query("DELETE FROM sections WHERE id=$editId");
    $msg = 'Section deleted.'; $action = 'list';
}

$teachers = $db->query("SELECT id, full_name FROM users WHERE role='teacher' AND is_active=1 ORDER BY full_name");
$editSection = null;
if ($action === 'edit' && $editId > 0) {
    $editSection = $db->query("SELECT * FROM sections WHERE id=$editId")->fetch_assoc();
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Sections</div>
        <div class="page-subtitle">Manage class sections and teacher assignments</div>
    </div>
    <?php if ($action === 'list'): ?>
    <a href="?action=add" class="btn btn-primary">+ Add Section</a>
    <?php endif; ?>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType; ?>" data-auto-dismiss><?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card">
    <div class="card-title"><?php echo $action === 'edit' ? 'Edit Section' : 'Add Section'; ?></div>
    <form method="POST">
        <input type="hidden" name="id" value="<?php echo $editSection['id'] ?? 0; ?>">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Section Name *</label>
                <input type="text" name="section_name" class="form-control" required
                       value="<?php echo htmlspecialchars($editSection['section_name'] ?? ''); ?>"
                       placeholder="e.g. Grade 7 - Orchid">
            </div>
            <div class="form-group">
                <label class="form-label">Grade Level</label>
                <input type="text" name="grade_level" class="form-control"
                       value="<?php echo htmlspecialchars($editSection['grade_level'] ?? ''); ?>"
                       placeholder="e.g. Grade 7">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Assigned Teacher</label>
            <select name="teacher_id" class="form-control">
                <option value="0">— None —</option>
                <?php while ($t = $teachers->fetch_assoc()): ?>
                <option value="<?php echo $t['id']; ?>" <?php echo (($editSection['teacher_id'] ?? 0) == $t['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($t['full_name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Save Section</button>
            <a href="?action=list" class="btn">Cancel</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Section Name</th>
                <th>Grade Level</th>
                <th>Assigned Teacher</th>
                <th>Students</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sections = $db->query("
                SELECT sec.*, u.full_name as teacher_name,
                       (SELECT COUNT(*) FROM students WHERE section_id=sec.id) as student_count
                FROM sections sec
                LEFT JOIN users u ON sec.teacher_id=u.id
                ORDER BY sec.section_name
            ");
            while ($row = $sections->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['section_name']); ?></td>
                <td><?php echo htmlspecialchars($row['grade_level'] ?? '—'); ?></td>
                <td><?php echo htmlspecialchars($row['teacher_name'] ?? '—'); ?></td>
                <td class="text-mono"><?php echo $row['student_count']; ?></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?action=edit&id=<?php echo $row['id']; ?>" class="btn btn-sm">Edit</a>
                        <a href="?action=delete&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger"
                           data-confirm="Delete section '<?php echo htmlspecialchars($row['section_name']); ?>'?">Del</a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
