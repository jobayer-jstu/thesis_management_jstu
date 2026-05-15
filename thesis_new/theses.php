<?php
require_once 'config.php';
require_once 'includes/header.php';

$db = getDB();

// Handle create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    if (isRole('student','teacher','admin')) {
        $stmt = $db->prepare(
            'INSERT INTO theses (title, abstract, student_id, supervisor_id, department, year, soft_copy_url, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $_POST['title'],
            $_POST['abstract'] ?: null,
            $_POST['student_id'],
            $_POST['supervisor_id'] ?: null,
            $_POST['department'] ?: null,
            $_POST['year'] ?: null,
            $_POST['soft_copy_url'] ?: null,
            'draft',
        ]);
        logActivity('thesis', 'New thesis created: ' . $_POST['title']);
        header('Location: theses.php?success=1');
        exit;
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'status') {
    if (isRole('teacher','admin')) {
        $stmt = $db->prepare('UPDATE theses SET status=?, updated_at=NOW() WHERE id=?');
        $stmt->execute([$_POST['status'], $_POST['thesis_id']]);
        logActivity('status', 'Thesis status updated to ' . $_POST['status']);
        header('Location: theses.php?success=1');
        exit;
    }
}

$search = trim($_POST['search'] ?? $_GET['search'] ?? '');
$filterStatus = $_GET['status'] ?? '';

$sql = "SELECT t.*, u.name AS student_name, s.name AS supervisor_name
        FROM theses t
        JOIN users u ON u.id = t.student_id
        LEFT JOIN users s ON s.id = t.supervisor_id
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= ' AND (t.title LIKE ? OR u.name LIKE ? OR t.department LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filterStatus) {
    $sql .= ' AND t.status = ?';
    $params[] = $filterStatus;
}
if (isRole('student')) {
    $sql .= ' AND t.student_id = ?';
    $params[] = $user['id'];
}

$sql .= ' ORDER BY t.created_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$theses = $stmt->fetchAll();

$students   = $db->query("SELECT id, name FROM users WHERE role='student' ORDER BY name")->fetchAll();
$teachers   = $db->query("SELECT id, name FROM users WHERE role='teacher' ORDER BY name")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="page-title mb-0"><i class="bi bi-book me-2"></i>Theses</div>
    <?php if (isRole('student','teacher','admin')): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addThesisModal">
        <i class="bi bi-plus-lg me-1"></i>Add Thesis
    </button>
    <?php endif; ?>
</div>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show">Operation successful. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-3 p-3">
    <form class="row g-2" method="GET">
        <div class="col-md-6">
            <input type="text" name="search" class="form-control" placeholder="Search by title, student, department..." value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach (['draft','submitted','under_review','approved','rejected'] as $s): ?>
                <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-outline-primary w-100"><i class="bi bi-search me-1"></i>Search</button>
        </div>
    </form>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="bg-light">
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Student</th>
                    <th>Supervisor</th>
                    <th>Dept</th>
                    <th>Year</th>
                    <th>Status</th>
                    <th>Soft Copy</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($theses)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No theses found.</td></tr>
                <?php else: foreach ($theses as $i => $t): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td class="fw-semibold"><?= e($t['title']) ?></td>
                    <td><?= e($t['student_name']) ?></td>
                    <td><?= e($t['supervisor_name'] ?? '—') ?></td>
                    <td><?= e($t['department'] ?? '—') ?></td>
                    <td><?= e($t['year'] ?? '—') ?></td>
                    <td><?= statusBadge($t['status']) ?></td>
                    <td>
                        <?php if ($t['soft_copy_url']): ?>
                        <a href="<?= e($t['soft_copy_url']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-file-earmark-pdf"></i> View
                        </a>
                        <?php else: ?>
                        <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="thesis_detail.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i>
                        </a>
                        <?php if (isRole('teacher','admin')): ?>
                        <button class="btn btn-sm btn-outline-success" onclick="openStatusModal(<?= $t['id'] ?>, '<?= $t['status'] ?>')">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<!-- Add Thesis Modal -->
<div class="modal fade" id="addThesisModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-header"><h5 class="modal-title">Add New Thesis</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold">Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Student *</label>
                    <select name="student_id" class="form-select" required>
                        <option value="">Select student</option>
                        <?php foreach ($students as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= isRole('student') && $user['id'] == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Supervisor</label>
                    <select name="supervisor_id" class="form-select">
                        <option value="">None</option>
                        <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Department</label>
                    <input type="text" name="department" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Year</label>
                    <input type="number" name="year" class="form-control" value="<?= date('Y') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Soft Copy URL (PDF link)</label>
                    <input type="url" name="soft_copy_url" class="form-control" placeholder="https://...">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Abstract</label>
                    <textarea name="abstract" class="form-control" rows="4"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Thesis</button>
            </div>
        </form>
    </div>
</div>

<!-- Status Update Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="thesis_id" id="statusThesisId">
            <div class="modal-header"><h5 class="modal-title">Update Thesis Status</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <select name="status" id="statusSelect" class="form-select">
                    <?php foreach (['draft','submitted','under_review','approved','rejected'] as $s): ?>
                    <option value="<?= $s ?>"><?= ucwords(str_replace('_',' ',$s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function openStatusModal(id, currentStatus) {
    document.getElementById('statusThesisId').value = id;
    document.getElementById('statusSelect').value = currentStatus;
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>
