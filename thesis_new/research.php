<?php
require_once 'config.php';
require_once 'includes/header.php';

$db = getDB();

// Upload (student and teacher only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    if (!isRole('student','teacher','admin')) { die('Unauthorized'); }
    $db->prepare(
        'INSERT INTO research_materials (type, title, description, url, file_url, uploaded_by, tags) VALUES (?,?,?,?,?,?,?)'
    )->execute([
        $_POST['type'],
        $_POST['title'],
        $_POST['description'] ?: null,
        $_POST['url'] ?: null,
        $_POST['file_url'] ?: null,
        $user['id'],
        $_POST['tags'] ?: null,
    ]);
    logActivity('upload', 'Research material uploaded: ' . $_POST['title']);
    header('Location: research.php?tab=' . $_POST['type'] . '&success=1');
    exit;
}

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $row = $db->prepare('SELECT uploaded_by FROM research_materials WHERE id=?');
    $row->execute([$_POST['material_id']]);
    $row = $row->fetch();
    if ($row && ($row['uploaded_by'] == $user['id'] || isRole('admin'))) {
        $db->prepare('DELETE FROM research_materials WHERE id=?')->execute([$_POST['material_id']]);
    }
    header('Location: research.php?success=1');
    exit;
}

$activeTab = $_GET['tab'] ?? 'video';
$videos   = $db->query("SELECT r.*, u.name AS uploader_name, u.role AS uploader_role FROM research_materials r JOIN users u ON u.id=r.uploaded_by WHERE r.type='video' ORDER BY r.created_at DESC")->fetchAll();
$notes    = $db->query("SELECT r.*, u.name AS uploader_name, u.role AS uploader_role FROM research_materials r JOIN users u ON u.id=r.uploaded_by WHERE r.type='note' ORDER BY r.created_at DESC")->fetchAll();
$datasets = $db->query("SELECT r.*, u.name AS uploader_name, u.role AS uploader_role FROM research_materials r JOIN users u ON u.id=r.uploaded_by WHERE r.type='dataset' ORDER BY r.created_at DESC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="page-title mb-0"><i class="bi bi-collection me-2"></i>Research Materials</div>
    <?php if (isRole('student','teacher','admin')): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
        <i class="bi bi-upload me-1"></i>Upload Material
    </button>
    <?php endif; ?>
</div>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show">Done. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<ul class="nav tab-nav mb-3">
    <li class="nav-item"><a class="nav-link <?= $activeTab==='video' ? 'active' : '' ?>" href="?tab=video"><i class="bi bi-play-circle me-1"></i>Video Links (<?= count($videos) ?>)</a></li>
    <li class="nav-item"><a class="nav-link <?= $activeTab==='note' ? 'active' : '' ?>" href="?tab=note"><i class="bi bi-file-text me-1"></i>Notes (<?= count($notes) ?>)</a></li>
    <li class="nav-item"><a class="nav-link <?= $activeTab==='dataset' ? 'active' : '' ?>" href="?tab=dataset"><i class="bi bi-database me-1"></i>Datasets (<?= count($datasets) ?>)</a></li>
</ul>

<?php
$displayItems = match($activeTab) {
    'video'   => $videos,
    'note'    => $notes,
    'dataset' => $datasets,
    default   => $videos,
};
?>

<div class="row g-3">
    <?php if (empty($displayItems)): ?>
    <div class="col-12"><div class="card text-center py-5 text-muted">No <?= $activeTab ?>s uploaded yet.</div></div>
    <?php else: foreach ($displayItems as $m): ?>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="fw-bold mb-0"><?= e($m['title']) ?></h6>
                    <span class="badge <?= $m['type']==='video'?'bg-danger':($m['type']==='note'?'bg-primary':'bg-success') ?>">
                        <?= ucfirst($m['type']) ?>
                    </span>
                </div>
                <?php if ($m['description']): ?>
                <p class="small text-muted mb-2"><?= e($m['description']) ?></p>
                <?php endif; ?>
                <?php if ($m['tags']): ?>
                <div class="mb-2">
                    <?php foreach (explode(',', $m['tags']) as $tag): ?>
                    <span class="badge bg-light text-dark border"><?= e(trim($tag)) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="text-muted small mb-2">
                    By <?= e($m['uploader_name']) ?> <span class="badge bg-secondary"><?= e($m['uploader_role']) ?></span>
                    &bull; <?= date('M j, Y', strtotime($m['created_at'])) ?>
                </div>
                <div class="d-flex gap-2">
                    <?php if ($m['url']): ?>
                    <a href="<?= e($m['url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Open Link
                    </a>
                    <?php endif; ?>
                    <?php if ($m['file_url']): ?>
                    <a href="<?= e($m['file_url']) ?>" target="_blank" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-download me-1"></i>Download
                    </a>
                    <?php endif; ?>
                    <?php if ($m['uploaded_by'] == $user['id'] || isRole('admin')): ?>
                    <form method="POST" onsubmit="return confirm('Delete this item?')" class="ms-auto">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="material_id" value="<?= $m['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="upload">
            <div class="modal-header"><h5 class="modal-title">Upload Research Material</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Type *</label>
                    <select name="type" class="form-select" id="materialType" required onchange="toggleFields()">
                        <option value="video">Video Link</option>
                        <option value="note">Note / Document</option>
                        <option value="dataset">Dataset</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="col-12 field-url">
                    <label class="form-label fw-semibold">Video/External URL</label>
                    <input type="url" name="url" class="form-control" placeholder="https://youtube.com/...">
                </div>
                <div class="col-12 field-file">
                    <label class="form-label fw-semibold">File Download URL</label>
                    <input type="url" name="file_url" class="form-control" placeholder="https://...">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Tags (comma-separated)</label>
                    <input type="text" name="tags" class="form-control" placeholder="machine learning, nlp, research">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Upload</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleFields() {
    const type = document.getElementById('materialType').value;
    document.querySelector('.field-url').style.display  = type === 'video'   ? '' : 'none';
    document.querySelector('.field-file').style.display = type !== 'video'   ? '' : 'none';
}
toggleFields();
</script>

<?php require_once 'includes/footer.php'; ?>
