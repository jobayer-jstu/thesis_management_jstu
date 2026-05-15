<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'thesis_hub');
define('DB_USER', 'root');       // change to your MySQL username
define('DB_PASS', '');           // change to your MySQL password
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}

function requireLogin(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user'])) {
        header('Location: index.php');
        exit;
    }
}

function currentUser(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return $_SESSION['user'] ?? null;
}

function isRole(string ...$roles): bool {
    $user = currentUser();
    return $user && in_array($user['role'], $roles, true);
}

function logActivity(string $type, string $description): void {
    $user = currentUser();
    $db   = getDB();
    $stmt = $db->prepare('INSERT INTO activity (type, description, user_id, user_name) VALUES (?, ?, ?, ?)');
    $stmt->execute([$type, $description, $user['id'] ?? null, $user['name'] ?? null]);
}

function statusBadge(string $status): string {
    $map = [
        'draft'        => 'secondary',
        'submitted'    => 'primary',
        'under_review' => 'warning',
        'approved'     => 'success',
        'rejected'     => 'danger',
        'pending'      => 'warning',
        'reviewed'     => 'info',
    ];
    $color = $map[$status] ?? 'secondary';
    $label = ucwords(str_replace('_', ' ', $status));
    return "<span class=\"badge bg-{$color}\">{$label}</span>";
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
