<?php
requireLogin();
$user = currentUser();
$page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thesis Hub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-navy sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="bi bi-journal-bookmark-fill me-2"></i>Thesis Hub
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'theses' ? 'active' : '' ?>" href="theses.php">
                        <i class="bi bi-book me-1"></i>Theses
                    </a>
                </li>
                <?php if (isRole('student')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'my_theses' ? 'active' : '' ?>" href="my_theses.php">
                        <i class="bi bi-folder me-1"></i>My Theses
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'submit_thesis' ? 'active' : '' ?>" href="submit_thesis.php">
                        <i class="bi bi-upload me-1"></i>Submit Thesis
                    </a>
                </li>
                <?php endif; ?>
                <?php if (isRole('teacher', 'admin')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'submissions' ? 'active' : '' ?>" href="submissions.php">
                        <i class="bi bi-inbox me-1"></i>Submissions
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'deadlines' ? 'active' : '' ?>" href="deadlines.php">
                        <i class="bi bi-calendar-event me-1"></i>Deadlines
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'sourcecode' ? 'active' : '' ?>" href="sourcecode.php">
                        <i class="bi bi-code-slash me-1"></i>Source Code
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'research' ? 'active' : '' ?>" href="research.php">
                        <i class="bi bi-collection me-1"></i>Research
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'publications' ? 'active' : '' ?>" href="publications.php">
                        <i class="bi bi-journal-text me-1"></i>Publications
                    </a>
                </li>
                <?php if (isRole('admin')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'users' ? 'active' : '' ?>" href="users.php">
                        <i class="bi bi-people me-1"></i>Users
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <span class="text-light small">
                    <i class="bi bi-person-circle me-1"></i>
                    <?= e($user['name']) ?>
                    <span class="badge bg-info ms-1"><?= e($user['role']) ?></span>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid py-4 px-4">
