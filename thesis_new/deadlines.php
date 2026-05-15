<?php
require_once 'config.php';
require_once 'includes/header.php';

$db = getDB();

// Create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isRole('teacher','admin')) { die('Unauthorized'); }

    if ($_POST['action'] === 'create') {
        $db->prepare('INSERT INTO deadlines (title, description, due_date, created_by, target_role) VALUES (?,?,?,?,?)')
           ->execute([$_POST['title'], $_POST['description'] ?: null, $_POST['due_date'], $user['id'], $_POST['target_role'] ?: null]);
        logActivity('deadline', 'New deadline set: ' . $_POST['title']);
    } elseif ($_POST['action'] === 'delete') {
        $db->prepare('DELETE FROM deadlines WHERE id=?')->execute([$_POST['deadline_id']]);
    }
    header('Location: deadlines.php?success=1');
    exit;
}

$deadlines = $db->query(
    'SELECT d.*, u.name AS creator_name FROM deadlines d
     JOIN users u ON u.id = d.created_by ORDER BY d.due_date ASC'
)->fetchAll();

$today = date('Y-m-d');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="page-title mb-0"><i class="bi bi-calendar-event me-2"></i>Deadlines</div>
    <?php if (isRole('teacher','admin')): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDeadlineModal">
        <i class="bi bi-plus-lg me-1"></i>Add Deadline
    </button>
    <?php endif; ?>
</div>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show">Saved successfully. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="bg-light">
                <tr><th>#</th><th>Title</th><th>Description</th><th>Due Date</th><th>Target</th><th>Set By</th><th>Status</th>
                <?php if (isRole('teacher','admin')): ?><th></th><?php endif; ?></tr>
            </thead>
            <tbody>
                <?php if (empty($deadlines)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No deadlines found.</td></tr>
                <?php else: foreach ($deadlines as $i => $d): ?>
                <?php $overdue = $d['due_date'] < $today; ?>
                <tr class="<?= $overdue ? 'table-secondary' : '' ?>">
                    <td><?= $i + 1 ?></td>
                    <td class="fw-semibold"><?= e($d['title']) ?></td>
                    <td><small class="text-muted"><?= e($d['description'] ?? '—') ?></small></td>
                    <td>
                        <span class="badge <?= $overdue ? 'bg-secondary' : 'bg-danger' ?>">
                            <?= e($d['due_date']) ?>
                        </span>
                    </td>
                    <td><?= e($d['target_role'] ? ucfirst($d['target_role']) : 'All') ?></td>
                    <td><?= e($d['creator_name']) ?></td>
                    <td><?= $overdue ? '<span class="badge bg-secondary">Expired</span>' : '<span class="badge bg-success">Active</span>' ?></td>
                    <?php if (isRole('teacher','admin')): ?>
                    <td>
                        <form method="POST" onsubmit="return confirm('Delete this deadline?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="deadline_id" value="<?= $d['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<!-- Add Deadline Modal -->
<?php if (isRole('teacher','admin')): ?>
<div class="modal fade" id="addDeadlineModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-header"><h5 class="modal-title">Add Deadline</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold">Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Due Date *</label>
                    <input type="date" name="due_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Target Role</label>
                    <select name="target_role" class="form-select">
                        <option value="">All</option>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Deadline</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
