<?php
$pageTitle = 'Users — Admin';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');

$db = getDB();
$msg = ''; $msgType = 'success';
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = (int)($_POST['id'] ?? 0);
    $username = sanitize($_POST['username'] ?? '');
    $fullName = sanitize($_POST['full_name'] ?? '');
    $role     = in_array($_POST['role'] ?? '', ['admin','teacher','guard']) ? $_POST['role'] : 'guard';
    $email    = sanitize($_POST['email'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $password = trim($_POST['password'] ?? '');

    if ($id > 0) {
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET username=?,full_name=?,role=?,email=?,is_active=?,password=? WHERE id=?");
            $stmt->bind_param("ssssisi", $username,$fullName,$role,$email,$isActive,$hash,$id);
        } else {
            $stmt = $db->prepare("UPDATE users SET username=?,full_name=?,role=?,email=?,is_active=? WHERE id=?");
            $stmt->bind_param("ssssii", $username,$fullName,$role,$email,$isActive,$id);
        }
    } else {
        if (empty($password)) { $msg = 'Password is required for new user.'; $msgType = 'error'; }
        else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username,password,full_name,role,email,is_active) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param("sssssi", $username,$hash,$fullName,$role,$email,$isActive);
        }
    }
    if (empty($msg)) {
        if ($stmt->execute()) { $msg = 'User saved.'; $action = 'list'; }
        else { $msg = $db->error; $msgType = 'error'; }
    }
}

if ($action === 'delete' && $editId > 0 && $editId !== (int)$_SESSION['user_id']) {
    $db->query("DELETE FROM users WHERE id=$editId");
    $msg = 'User deleted.'; $action = 'list';
}

$editUser = null;
if ($action === 'edit' && $editId > 0) {
    $editUser = $db->query("SELECT * FROM users WHERE id=$editId")->fetch_assoc();
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">System Users</div>
        <div class="page-subtitle">Manage admin, teacher, and guard accounts</div>
    </div>
    <?php if ($action === 'list'): ?>
    <a href="?action=add" class="btn btn-primary">+ Add User</a>
    <?php endif; ?>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType; ?>" data-auto-dismiss><?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card">
    <div class="card-title"><?php echo $action === 'edit' ? 'Edit User' : 'Add New User'; ?></div>
    <form method="POST">
        <input type="hidden" name="id" value="<?php echo $editUser['id'] ?? 0; ?>">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" name="full_name" class="form-control" required
                       value="<?php echo htmlspecialchars($editUser['full_name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Username *</label>
                <input type="text" name="username" class="form-control" required
                       value="<?php echo htmlspecialchars($editUser['username'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Role *</label>
                <select name="role" class="form-control">
                    <?php foreach (['admin','teacher','guard'] as $r): ?>
                    <option value="<?php echo $r; ?>" <?php echo (($editUser['role'] ?? '') === $r) ? 'selected' : ''; ?>><?php echo ucfirst($r); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control"
                       value="<?php echo htmlspecialchars($editUser['email'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Password <?php echo $action === 'edit' ? '(leave blank to keep current)' : '*'; ?></label>
                <input type="password" name="password" class="form-control" <?php echo $action === 'add' ? 'required' : ''; ?>>
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:4px;">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-family:var(--font-mono);font-size:0.78rem;color:var(--text2);">
                    <input type="checkbox" name="is_active" value="1" <?php echo (($editUser['is_active'] ?? 1) ? 'checked' : ''); ?>>
                    Active Account
                </label>
            </div>
        </div>
        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Save User</button>
            <a href="?action=list" class="btn">Cancel</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Role</th>
                <th>Email</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $users = $db->query("SELECT * FROM users ORDER BY role, full_name");
            while ($row = $users->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                <td class="text-mono"><?php echo htmlspecialchars($row['username']); ?></td>
                <td><span class="badge badge-<?php echo $row['role']; ?>"><?php echo $row['role']; ?></span></td>
                <td class="text-sm"><?php echo htmlspecialchars($row['email'] ?? '—'); ?></td>
                <td><span class="badge badge-<?php echo $row['is_active'] ? 'active' : 'inactive'; ?>"><?php echo $row['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?action=edit&id=<?php echo $row['id']; ?>" class="btn btn-sm">Edit</a>
                        <?php if ($row['id'] !== (int)$_SESSION['user_id']): ?>
                        <a href="?action=delete&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger"
                           data-confirm="Delete user '<?php echo htmlspecialchars($row['username']); ?>'?">Del</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
