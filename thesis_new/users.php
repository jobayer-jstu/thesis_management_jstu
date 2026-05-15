<?php
require_once 'config.php';
require_once 'includes/header.php';

if (!isRole('admin')) {
    echo '<div class="alert alert-danger">Access denied. Admin only.</div>';
    require_once 'includes/footer.php';
    exit;
}

$db = getDB();

// Create user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $db->prepare(
        'INSERT INTO users (name, email, password_hash, role, department, student_id) VALUES (?,?,?,?,?,?)'
    )->execute([
        $_POST['name'], $_POST['email'], $hash,
        $_POST['role'], $_POST['department'] ?: null, $_POST['student_id'] ?: null,
    ]);
    logActivity('registered', 'New user registered: ' . $_POST['name']);
    header('Location: users.php?success=1');
    exit;
}

// Delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if ($_POST['user_id'] != $user['id']) {
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$_POST['user_id']]);
    }
    header('Location: users.php?success=1');
    exit;
}

$filterRole = $_GET['role'] ?? '';
$sql    = 'SELECT * FROM users WHERE 1=1';
$params = [];
if ($filterRole) { $sql .= ' AND role=?'; $params[] = $filterRole; }
$sql .= ' ORDER BY role, name';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="page-title mb-0"><i class="bi bi-people me-2"></i>User Management</div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus me-1"></i>Add User
    </button>
</div>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show">Done. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Filter -->
<div class="card mb-3 p-3">
    <form class="row g-2" method="GET">
        <div class="col-md-3">
            <select name="role" class="form-select">
                <option value="">All Roles</option>
                <option value="admin"   <?= $filterRole==='admin'   ? 'selected' : '' ?>>Admin</option>
                <option value="teacher" <?= $filterRole==='teacher' ? 'selected' : '' ?>>Teacher</option>
                <option value="student" <?= $filterRole==='student' ? 'selected' : '' ?>>Student</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-primary w-100">Filter</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="bg-light">
                <tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Student ID</th><th>Joined</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No users found.</td></tr>
                <?php else: foreach ($users as $i => $u): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td class="fw-semibold"><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td>
                        <span class="badge <?= $u['role']==='admin'?'bg-danger':($u['role']==='teacher'?'bg-primary':'bg-success') ?>">
                            <?= ucfirst($u['role']) ?>
                        </span>
                    </td>
                    <td><?= e($u['department'] ?? '—') ?></td>
                    <td><?= e($u['student_id'] ?? '—') ?></td>
                    <td><small><?= date('M j, Y', strtotime($u['created_at'])) ?></small></td>
                    <td>
                        <?php if ($u['id'] != $user['id']): ?>
                        <form method="POST" onsubmit="return confirm('Delete user <?= e(addslashes($u['name'])) ?>?')" style="display:inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php else: ?>
                        <span class="text-muted small">(you)</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-header"><h5 class="modal-title">Add New User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold">Full Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Password *</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Role *</label>
                    <select name="role" class="form-select" required>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Department</label>
                    <input type="text" name="department" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Student ID</label>
                    <input type="text" name="student_id" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
