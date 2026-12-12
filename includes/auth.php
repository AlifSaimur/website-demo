<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user']);
}

function isManagement(): bool {
    return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'management';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireManagement(): void {
    requireLogin();
    if (!isManagement()) {
        header('Location: index.php?error=restricted');
        exit;
    }
}

function loginUser(array $userRow): void {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'         => (int)$userRow['id'],
        'full_name'  => $userRow['full_name'],
        'email'      => $userRow['email'],
        'department' => $userRow['department'],
        'role'       => $userRow['role'],
    ];
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
