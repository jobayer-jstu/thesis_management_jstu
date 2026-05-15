<?php
require_once 'config.php';
require_once 'includes/header.php';

$db = getDB();

$totalTheses     = $db->query('SELECT COUNT(*) FROM theses')->fetchColumn();
$totalStudents   = $db->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalTeachers   = $db->query("SELECT COUNT(*) FROM users WHERE role='teacher'")->fetchColumn();
$totalSubmissions= $db->query('SELECT COUNT(*) FROM submissions')->fetchColumn();
$pendingSubm     = $db->query("SELECT COUNT(*) FROM submissions WHERE status='pending'")->fetchColumn();
$approvedTheses  = $db->query("SELECT COUNT(*) FROM theses WHERE status='approved'")->fetchColumn();
$totalPubs       = $db->query('SELECT COUNT(*) FROM publications')->fetchColumn();
$totalResearch   = $db->query('SELECT COUNT(*) FROM research_materials')->fetchColumn();

$deadlines = $db->query(
    "SELECT d.*, u.name AS creator_name FROM deadlines d
     JOIN users u ON u.id = d.created_by
     WHERE d.due_date >= CURDATE() ORDER BY d.due_date ASC LIMIT 5"
)->fetchAll();

$activities = $db->query(
    'SELECT * FROM activity ORDER BY created_at DESC LIMIT 10'
)->fetchAll();
?>

<div class="page-title"><i class="bi bi-speedometer2 me-2"></i>Dashboard</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card blue">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $totalTheses ?></div>
                    <div class="stat-label">Total Theses</div>
                </div>
                <i class="bi bi-book stat-icon"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card green">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $totalStudents ?></div>
                    <div class="stat-label">Students</div>
                </div>
                <i class="bi bi-mortarboard stat-icon"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card purple">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $totalSubmissions ?></div>
                    <div class="stat-label">Submissions</div>
                </div>
                <i class="bi bi-inbox stat-icon"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card orange">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= $approvedTheses ?></div>
                    <div class="stat-label">Approved Theses</div>
                </div>
                <i class="bi bi-patch-check stat-icon"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card p-3 text-center">
            <div class="fw-bold fs-4 text-primary"><?= $totalTeachers ?></div>
            <div class="text-muted small">Teachers</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3 text-center">
            <div class="fw-bold fs-4 text-warning"><?= $pendingSubm ?></div>
            <div class="text-muted small">Pending Reviews</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3 text-center">
            <div class="fw-bold fs-4 text-info"><?= $totalPubs ?></div>
            <div class="text-muted small">Publications</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3 text-center">
            <div class="fw-bold fs-4 text-success"><?= $totalResearch ?></div>
            <div class="text-muted small">Research Materials</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Upcoming Deadlines -->
    <div class="col-md-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-event me-2"></i>Upcoming Deadlines</span>
                <?php if (isRole('teacher','admin')): ?>
                <a href="deadlines.php" class="btn btn-sm btn-outline-primary">Manage</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($deadlines)): ?>
                <p class="text-muted small">No upcoming deadlines.</p>
                <?php else: foreach ($deadlines as $d): ?>
                <div class="deadline-item">
                    <div>
                        <div class="fw-semibold small"><?= e($d['title']) ?></div>
                        <div class="text-muted" style="font-size:.78rem">Set by <?= e($d['creator_name']) ?></div>
                    </div>
                    <span class="badge bg-danger"><?= e($d['due_date']) ?></span>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-activity me-2"></i>Recent Activity</div>
            <div class="card-body">
                <?php if (empty($activities)): ?>
                <p class="text-muted small">No recent activity.</p>
                <?php else: foreach ($activities as $a): ?>
                <div class="activity-item">
                    <div class="activity-dot"></div>
                    <div>
                        <div class="small"><?= e($a['description']) ?></div>
                        <div class="text-muted" style="font-size:.75rem">
                            <?= e($a['user_name'] ?? 'System') ?> &mdash;
                            <?= date('M j, Y g:i A', strtotime($a['created_at'])) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
