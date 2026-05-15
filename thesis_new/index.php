<?php
require_once 'config.php';
session_start();

if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id'         => $user['id'],
                'name'       => $user['name'],
                'email'      => $user['email'],
                'role'       => $user['role'],
                'department' => $user['department'],
                'student_id' => $user['student_id'],
            ];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please enter your email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thesis Hub &mdash; Login</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="login-wrapper">
    <div class="login-card card p-4">
        <div class="login-logo"><i class="bi bi-journal-bookmark-fill"></i></div>
        <h2 class="text-center fw-bold mb-1" style="color:#1e3a5f">Thesis Hub</h2>
        <p class="text-center text-muted small mb-4">Academic Thesis Management System</p>

        <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" name="email" class="form-control"
                       value="<?= e($_POST['email'] ?? 'admin@thesis.edu') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Password</label>
                <input type="password" name="password" class="form-control" value="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background:#1e3a5f;border-color:#1e3a5f">
                Sign In
            </button>
        </form>

        <hr class="my-3">
        <p class="text-center text-muted small mb-2">Or sign in as demo user:</p>
        <div class="d-flex gap-2">
            <button class="demo-btn" onclick="fillDemo('admin@thesis.edu')">
                <i class="bi bi-person-badge me-1 text-danger"></i><strong>Admin</strong>
            </button>
            <button class="demo-btn" onclick="fillDemo('teacher@thesis.edu')">
                <i class="bi bi-person-workspace me-1 text-primary"></i><strong>Teacher</strong>
            </button>
            <button class="demo-btn" onclick="fillDemo('student@thesis.edu')">
                <i class="bi bi-person me-1 text-success"></i><strong>Student</strong>
            </button>
        </div>
    </div>
</div>
<script>
function fillDemo(email) {
    document.querySelector('input[name=email]').value = email;
    document.querySelector('input[name=password]').value = 'password';
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
