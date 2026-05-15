<?php
require_once 'config.php';
require_once 'includes/header.php';

if (!isRole('student')) {
    echo '<div class="alert alert-danger">Access denied.</div>';
    require_once 'includes/footer.php';
    exit;
}

$db   = getDB();
$stmt = $db->prepare(
    'SELECT t.*, u.name AS supervisor_name FROM theses t
     LEFT JOIN users u ON u.id = t.supervisor_id
     WHERE t.student_id=? ORDER BY t.created_at DESC'
);
$stmt->execute([$user['id']]);
$theses = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="page-title mb-0"><i class="bi bi-folder me-2"></i>My Theses</div>
    <a href="theses.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Thesis</a>
</div>

<?php if (empty($theses)): ?>
<div class="card text-center py-5">
    <div class="text-muted"><i class="bi bi-folder2-open fs-1 d-block mb-2"></i>You have no theses yet.<br>
    <a href="theses.php" class="btn btn-primary mt-3">Create Your First Thesis</a></div>
</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($theses as $t): ?>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="fw-bold mb-0"><?= e($t['title']) ?></h6>
                    <?= statusBadge($t['status']) ?>
                </div>
                <div class="text-muted small mb-2">
                    Supervisor: <?= e($t['supervisor_name'] ?? 'Not assigned') ?>
                    &bull; <?= e($t['department'] ?? '') ?>
                    &bull; <?= e($t['year'] ?? '') ?>
                </div>
                <?php if ($t['abstract']): ?>
                <p class="small text-muted mb-2"><?= e(substr($t['abstract'], 0, 120)) ?>...</p>
                <?php endif; ?>
                <div class="d-flex gap-2 mt-2">
                    <a href="thesis_detail.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                    <?php if ($t['soft_copy_url']): ?>
                    <a href="<?= e($t['soft_copy_url']) ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-file-earmark-pdf"></i> PDF
                    </a>
                    <?php endif; ?>
                    <?php if ($t['status'] === 'draft'): ?>
                    <a href="submit_thesis.php" class="btn btn-sm btn-success">Submit</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
