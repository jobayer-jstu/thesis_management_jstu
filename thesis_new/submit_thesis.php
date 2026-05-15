<?php
require_once 'config.php';
require_once 'includes/header.php';

if (!isRole('student')) {
    echo '<div class="alert alert-danger">Only students can access this page.</div>';
    require_once 'includes/footer.php';
    exit;
}

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $db->prepare(
        'INSERT INTO submissions (thesis_id, student_id, status, notes) VALUES (?, ?, "pending", ?)'
    );
    $stmt->execute([
        $_POST['thesis_id'],
        $user['id'],
        $_POST['notes'] ?: null,
    ]);
    // Also update thesis status to submitted
    $db->prepare('UPDATE theses SET status="submitted", updated_at=NOW() WHERE id=? AND student_id=?')
       ->execute([$_POST['thesis_id'], $user['id']]);
    logActivity('submission', 'Thesis submitted for review: thesis #' . $_POST['thesis_id']);
    header('Location: submit_thesis.php?success=1');
    exit;
}

$myTheses = $db->prepare(
    "SELECT * FROM theses WHERE student_id=? AND status NOT IN ('rejected') ORDER BY created_at DESC"
);
$myTheses->execute([$user['id']]);
$myTheses = $myTheses->fetchAll();

$deadlines = $db->query(
    "SELECT d.*, u.name AS creator_name FROM deadlines d
     JOIN users u ON u.id = d.created_by
     WHERE d.due_date >= CURDATE() ORDER BY d.due_date ASC LIMIT 5"
)->fetchAll();
?>

<div class="page-title"><i class="bi bi-upload me-2"></i>Submit Thesis</div>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show">Thesis submitted for review. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Submission Form</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Thesis *</label>
                        <select name="thesis_id" class="form-select" required>
                            <option value="">Choose a thesis...</option>
                            <?php foreach ($myTheses as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= e($t['title']) ?> (<?= ucwords(str_replace('_',' ',$t['status'])) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($myTheses)): ?>
                        <div class="form-text text-danger">You have no theses to submit. <a href="theses.php">Create one first.</a></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Notes (optional)</label>
                        <textarea name="notes" class="form-control" rows="4"
                            placeholder="Any notes for your supervisor or reviewer..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary" <?= empty($myTheses) ? 'disabled' : '' ?>>
                        <i class="bi bi-upload me-1"></i>Submit for Review
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-calendar-event me-2"></i>Upcoming Deadlines</div>
            <div class="card-body">
                <?php if (empty($deadlines)): ?>
                <p class="text-muted small">No upcoming deadlines.</p>
                <?php else: foreach ($deadlines as $d): ?>
                <div class="deadline-item">
                    <div>
                        <div class="fw-semibold small"><?= e($d['title']) ?></div>
                        <div class="text-muted" style="font-size:.78rem"><?= e($d['description'] ?? '') ?></div>
                    </div>
                    <span class="badge bg-danger ms-2 text-nowrap"><?= e($d['due_date']) ?></span>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
