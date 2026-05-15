<?php
require_once 'config.php';
require_once 'includes/header.php';

$db = getDB();

// Handle review update (teacher/admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isRole('teacher','admin')) {
    $stmt = $db->prepare(
        'UPDATE submissions SET status=?, feedback_notes=?, grade=?, reviewed_at=NOW() WHERE id=?'
    );
    $stmt->execute([
        $_POST['status'],
        $_POST['feedback_notes'] ?: null,
        $_POST['grade'] ?: null,
        $_POST['submission_id'],
    ]);
    logActivity('review', 'Submission reviewed, status: ' . $_POST['status']);
    header('Location: submissions.php?success=1');
    exit;
}

$filterStatus = $_GET['status'] ?? '';
$sql = "SELECT sb.*, t.title AS thesis_title, u.name AS student_name
        FROM submissions sb
        JOIN theses t ON t.id = sb.thesis_id
        JOIN users u ON u.id = sb.student_id
        WHERE 1=1";
$params = [];

if ($filterStatus) { $sql .= ' AND sb.status=?'; $params[] = $filterStatus; }
if (isRole('student')) { $sql .= ' AND sb.student_id=?'; $params[] = $user['id']; }

$sql .= ' ORDER BY sb.submitted_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$submissions = $stmt->fetchAll();
?>

<div class="page-title"><i class="bi bi-inbox me-2"></i>Submissions</div>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show">Updated successfully. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Filter -->
<div class="card mb-3 p-3">
    <form class="row g-2" method="GET">
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach (['pending','reviewed','approved','rejected'] as $s): ?>
                <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= ucwords($s) ?></option>
                <?php endforeach; ?>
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
                <tr>
                    <th>#</th>
                    <th>Thesis</th>
                    <th>Student</th>
                    <th>Status</th>
                    <th>Grade</th>
                    <th>Feedback</th>
                    <th>Submitted</th>
                    <?php if (isRole('teacher','admin')): ?><th>Action</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($submissions)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No submissions found.</td></tr>
                <?php else: foreach ($submissions as $i => $s): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td class="fw-semibold"><?= e($s['thesis_title']) ?></td>
                    <td><?= e($s['student_name']) ?></td>
                    <td><?= statusBadge($s['status']) ?></td>
                    <td><?= e($s['grade'] ?? '—') ?></td>
                    <td><small class="text-muted"><?= e($s['feedback_notes'] ?? '—') ?></small></td>
                    <td><small><?= date('M j, Y', strtotime($s['submitted_at'])) ?></small></td>
                    <?php if (isRole('teacher','admin')): ?>
                    <td>
                        <button class="btn btn-sm btn-outline-primary"
                            onclick="openReviewModal(<?= $s['id'] ?>, '<?= $s['status'] ?>', '<?= addslashes($s['feedback_notes'] ?? '') ?>', '<?= addslashes($s['grade'] ?? '') ?>')">
                            <i class="bi bi-pencil-square"></i> Review
                        </button>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<!-- Review Modal -->
<?php if (isRole('teacher','admin')): ?>
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <input type="hidden" name="submission_id" id="reviewSubId">
            <div class="modal-header"><h5 class="modal-title">Review Submission</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" id="reviewStatus" class="form-select">
                        <?php foreach (['pending','reviewed','approved','rejected'] as $s): ?>
                        <option value="<?= $s ?>"><?= ucwords($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Grade</label>
                    <input type="text" name="grade" id="reviewGrade" class="form-control" placeholder="e.g. A+">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Feedback Notes</label>
                    <textarea name="feedback_notes" id="reviewFeedback" class="form-control" rows="4"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Save Review</button>
            </div>
        </form>
    </div>
</div>
<script>
function openReviewModal(id, status, feedback, grade) {
    document.getElementById('reviewSubId').value = id;
    document.getElementById('reviewStatus').value = status;
    document.getElementById('reviewFeedback').value = feedback;
    document.getElementById('reviewGrade').value = grade;
    new bootstrap.Modal(document.getElementById('reviewModal')).show();
}
</script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
