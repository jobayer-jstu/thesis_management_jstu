<?php
require_once 'config.php';
require_once 'includes/header.php';

$db = getDB();

// Create (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isRole('admin')) { die('Unauthorized'); }

    if ($_POST['action'] === 'create') {
        $db->prepare(
            'INSERT INTO publications (title, authors, journal, year, abstract, doi, url, created_by) VALUES (?,?,?,?,?,?,?,?)'
        )->execute([
            $_POST['title'], $_POST['authors'],
            $_POST['journal'] ?: null, $_POST['year'] ?: null,
            $_POST['abstract'] ?: null, $_POST['doi'] ?: null,
            $_POST['url'] ?: null, $user['id'],
        ]);
        logActivity('publication', 'New publication added: ' . $_POST['title']);
    } elseif ($_POST['action'] === 'delete') {
        $db->prepare('DELETE FROM publications WHERE id=?')->execute([$_POST['pub_id']]);
    }
    header('Location: publications.php?success=1');
    exit;
}

$publications = $db->query(
    'SELECT p.*, u.name AS creator_name FROM publications p
     JOIN users u ON u.id = p.created_by ORDER BY p.year DESC, p.created_at DESC'
)->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="page-title mb-0"><i class="bi bi-journal-text me-2"></i>Publications</div>
    <?php if (isRole('admin')): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPubModal">
        <i class="bi bi-plus-lg me-1"></i>Add Publication
    </button>
    <?php endif; ?>
</div>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show">Done. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if (empty($publications)): ?>
<div class="card text-center py-5 text-muted">No publications yet.</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($publications as $p): ?>
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <h6 class="fw-bold mb-1"><?= e($p['title']) ?></h6>
                        <div class="text-muted small mb-1">
                            <i class="bi bi-people me-1"></i><?= e($p['authors']) ?>
                        </div>
                        <div class="text-muted small mb-2">
                            <?php if ($p['journal']): ?>
                            <i class="bi bi-journal me-1"></i><?= e($p['journal']) ?>
                            <?php endif; ?>
                            <?php if ($p['year']): ?>&bull; <?= e($p['year']) ?><?php endif; ?>
                        </div>
                        <?php if ($p['abstract']): ?>
                        <p class="small text-muted mb-2"><?= e(substr($p['abstract'], 0, 200)) ?>...</p>
                        <?php endif; ?>
                        <div class="d-flex gap-2 flex-wrap">
                            <?php if ($p['doi']): ?>
                            <span class="badge bg-light text-dark border">
                                <i class="bi bi-link-45deg me-1"></i>DOI: <?= e($p['doi']) ?>
                            </span>
                            <?php endif; ?>
                            <?php if ($p['url']): ?>
                            <a href="<?= e($p['url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-box-arrow-up-right me-1"></i>View Paper
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (isRole('admin')): ?>
                    <form method="POST" onsubmit="return confirm('Delete this publication?')" class="ms-3">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="pub_id" value="<?= $p['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Add Publication Modal (admin only) -->
<?php if (isRole('admin')): ?>
<div class="modal fade" id="addPubModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-header"><h5 class="modal-title">Add Publication</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold">Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Authors *</label>
                    <input type="text" name="authors" class="form-control" placeholder="Smith J., Doe A." required>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Journal / Conference</label>
                    <input type="text" name="journal" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Year</label>
                    <input type="number" name="year" class="form-control" value="<?= date('Y') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">DOI</label>
                    <input type="text" name="doi" class="form-control" placeholder="10.xxxx/xxxxx">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">URL</label>
                    <input type="url" name="url" class="form-control" placeholder="https://...">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Abstract</label>
                    <textarea name="abstract" class="form-control" rows="4"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Publication</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
