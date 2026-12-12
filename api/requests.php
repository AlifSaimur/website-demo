<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required']);
    exit;
}

$pdo = getDBConnection();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isManagement()) {
        $stmt = $pdo->query("SELECT * FROM project_requests ORDER BY created_at DESC");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM project_requests WHERE user_id = :uid OR requester_email = :email ORDER BY created_at DESC");
        $stmt->execute([':uid' => $user['id'], ':email' => $user['email']]);
    }
    $rows = $stmt->fetchAll();
    echo json_encode([
        'status' => 'ok',
        'role'   => $user['role'],
        'count'  => count($rows),
        'data'   => $rows
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
