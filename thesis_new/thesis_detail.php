<?php
require_once 'config.php';
require_once 'includes/header.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: theses.php'); exit; }

$stmt = $db->prepare(
    'SELECT t.*, u.name AS student_name, s.name AS supervisor_name
     FROM theses t
     JOIN users u ON u.id = t.student_id
     LEFT JOIN users s ON s.id = t.supervisor_id
     WHERE t.id = ?'
);
$stmt->execute([$id]);
$thesis = $stmt->fetch();
if (!$thesis) { echo '<p class="text-danger">Thesis not found.</p>'; require_once 'includes/footer.php'; exit; }

$submissions = $db->prepare(
    'SELECT sb.*, u.name AS student_name FROM submissions sb
     JOIN users u ON u.id = sb.student_id WHERE sb.thesis_id = ? ORDER BY sb.submitted_at DESC'
);
$submissions->execute([$id]);
$submissions = $submissions->fetchAll();

$sourceCodes = $db->prepare(
    'SELECT sc.*, u.name AS uploader_name, u.role AS uploader_role FROM source_code sc
     JOIN users u ON u.id = sc.uploaded_by WHERE sc.thesis_id = ? ORDER BY sc.created_at DESC'
);
$sourceCodes->execute([$id]);
$sourceCodes = $sourceCodes->fetchAll();
?>

<div class="mb-3">
    <a href="theses.php" class="text-decoration-none text-muted small"><i class="bi bi-arrow-left me-1"></i>Back to Theses</a>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-book me-2"></i>Thesis Details</span>
        <?= statusBadge($thesis['status']) ?>
    </div>
    <div class="card-body">
        <h4 class="fw-bold mb-3"><?= e($thesis['title']) ?></h4>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small">Student</div>
                <div class="fw-semibold"><?= e($thesis['student_name']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Supervisor</div>
                <div class="fw-semibold"><?= e($thesis['supervisor_name'] ?? '—') ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Department</div>
                <div class="fw-semibold"><?= e($thesis['department'] ?? '—') ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Year</div>
                <div class="fw-semibold"><?= e($thesis['year'] ?? '—') ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Soft Copy</div>
                <div>
                    <?php if ($thesis['soft_copy_url']): ?>
                    <a href="<?= e($thesis['soft_copy_url']) ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Download PDF
                    </a>
                    <?php else: ?><span class="text-muted">Not available</span><?php endif; ?>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Created</div>
                <div class="fw-semibold"><?= date('M j, Y', strtotime($thesis['created_at'])) ?></div>
            </div>
        </div>
        <?php if ($thesis['abstract']): ?>
        <hr>
        <div class="text-muted small mb-1">Abstract</div>
        <p><?= e($thesis['abstract']) ?></p>
        <?php endif; ?>
    </div>
</div>

<!-- Submissions -->
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-inbox me-2"></i>Submissions</div>
    <div class="card-body p-0">
        <table class="table mb-0">
            <thead class="bg-light"><tr><th>Student</th><th>Status</th><th>Grade</th><th>Feedback</th><th>Submitted</th></tr></thead>
            <tbody>
                <?php if (empty($submissions)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No submissions yet.</td></tr>
                <?php else: foreach ($submissions as $s): ?>
                <tr>
                    <td><?= e($s['student_name']) ?></td>
                    <td><?= statusBadge($s['status']) ?></td>
                    <td><?= e($s['grade'] ?? '—') ?></td>
                    <td><small><?= e($s['feedback_notes'] ?? '—') ?></small></td>
                    <td><small><?= date('M j, Y', strtotime($s['submitted_at'])) ?></small></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Source Code -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-code-slash me-2"></i>Source Code Files</span>
        <a href="sourcecode.php?thesis_id=<?= $thesis['id'] ?>" class="btn btn-sm btn-outline-primary">Upload</a>
    </div>
    <div class="card-body p-0">
        <table class="table mb-0">
            <thead class="bg-light"><tr><th>File</th><th>Language</th><th>Uploaded By</th><th>Description</th><th>Link</th></tr></thead>
            <tbody>
                <?php if (empty($sourceCodes)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No source code uploaded yet.</td></tr>
                <?php else: foreach ($sourceCodes as $sc): ?>
                <tr>
                    <td class="fw-semibold"><?= e($sc['file_name']) ?></td>
                    <td><?= e($sc['language'] ?? '—') ?></td>
                    <td><?= e($sc['uploader_name']) ?> <span class="badge bg-secondary"><?= e($sc['uploader_role']) ?></span></td>
                    <td><small><?= e($sc['description'] ?? '—') ?></small></td>
                    <td><a href="<?= e($sc['file_url']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-up-right"></i></a></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
