<?php
require_once 'config.php';
require_once 'includes/header.php';

$db = getDB();
$filterThesisId = (int)($_GET['thesis_id'] ?? 0);

// Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    $db->prepare(
        'INSERT INTO source_code (thesis_id, uploaded_by, file_name, file_url, description, language) VALUES (?,?,?,?,?,?)'
    )->execute([
        $_POST['thesis_id'],
        $user['id'],
        $_POST['file_name'],
        $_POST['file_url'],
        $_POST['description'] ?: null,
        $_POST['language'] ?: null,
    ]);
    logActivity('upload', 'Source code uploaded: ' . $_POST['file_name']);
    header('Location: sourcecode.php?success=1');
    exit;
}

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $row = $db->prepare('SELECT uploaded_by FROM source_code WHERE id=?');
    $row->execute([$_POST['code_id']]);
    $row = $row->fetch();
    if ($row && ($row['uploaded_by'] == $user['id'] || isRole('admin'))) {
        $db->prepare('DELETE FROM source_code WHERE id=?')->execute([$_POST['code_id']]);
    }
    header('Location: sourcecode.php?success=1');
    exit;
}

$sql = 'SELECT sc.*, u.name AS uploader_name, u.role AS uploader_role, t.title AS thesis_title
        FROM source_code sc
        JOIN users u ON u.id = sc.uploaded_by
        JOIN theses t ON t.id = sc.thesis_id
        WHERE 1=1';
$params = [];
if ($filterThesisId) { $sql .= ' AND sc.thesis_id=?'; $params[] = $filterThesisId; }
$sql .= ' ORDER BY sc.created_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$codes = $stmt->fetchAll();

$theses = $db->query('SELECT id, title FROM theses ORDER BY title')->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="page-title mb-0"><i class="bi bi-code-slash me-2"></i>Source Code Repository</div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
        <i class="bi bi-upload me-1"></i>Upload Code
    </button>
</div>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show">Done. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="bg-light">
                <tr><th>#</th><th>File</th><th>Thesis</th><th>Language</th><th>Uploaded By</th><th>Description</th><th>Date</th><th>Link</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (empty($codes)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No source code uploaded yet.</td></tr>
                <?php else: foreach ($codes as $i => $c): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td class="fw-semibold"><i class="bi bi-file-earmark-code me-1"></i><?= e($c['file_name']) ?></td>
                    <td><small><?= e($c['thesis_title']) ?></small></td>
                    <td><?= e($c['language'] ?? '—') ?></td>
                    <td>
                        <?= e($c['uploader_name']) ?>
                        <span class="badge bg-secondary"><?= e($c['uploader_role']) ?></span>
                    </td>
                    <td><small class="text-muted"><?= e($c['description'] ?? '—') ?></small></td>
                    <td><small><?= date('M j, Y', strtotime($c['created_at'])) ?></small></td>
                    <td>
                        <a href="<?= e($c['file_url']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-box-arrow-up-right"></i>
                        </a>
                    </td>
                    <td>
                        <?php if ($c['uploaded_by'] == $user['id'] || isRole('admin')): ?>
                        <form method="POST" onsubmit="return confirm('Delete this file?')" style="display:inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="code_id" value="<?= $c['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="upload">
            <div class="modal-header"><h5 class="modal-title">Upload Source Code</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold">Thesis *</label>
                    <select name="thesis_id" class="form-select" required>
                        <option value="">Select thesis</option>
                        <?php foreach ($theses as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $filterThesisId == $t['id'] ? 'selected' : '' ?>><?= e($t['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">File Name *</label>
                    <input type="text" name="file_name" class="form-control" placeholder="main.py" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Programming Language</label>
                    <input type="text" name="language" class="form-control" placeholder="Python, C++, Java...">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">File URL / Repository Link *</label>
                    <input type="url" name="file_url" class="form-control" placeholder="https://github.com/..." required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Upload</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
