<?php
require_once __DIR__ . '/auth.php';
$currentPage = basename($_SERVER['PHP_SELF']);
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' | AI Foundry' : 'AI Foundry — Enterprise AI Intake & Pipeline' ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a href="index.php" class="brand">
                <span class="brand-icon">⚡</span>
                <div class="brand-text">
                    <span class="brand-title">AI Foundry</span>
                    <span class="brand-sub">Intake &amp; Delivery Hub</span>
                </div>
            </a>
            <?php if ($user): ?>
                <nav class="nav-links">
                    <?php if (isManagement()): ?>
                        <a href="index.php" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Management Dashboard</a>
                        <a href="users.php" class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>">Users &amp; Roles</a>
                    <?php else: ?>
                        <a href="index.php" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">My Requests</a>
                    <?php endif; ?>
                    <a href="submit.php" class="btn btn-primary btn-sm <?= $currentPage === 'submit.php' ? 'active-btn' : '' ?>">+ New Request</a>
                    
                    <div class="user-pill">
                        <span class="user-name"><?= e($user['full_name']) ?></span>
                        <span class="role-badge <?= $user['role'] === 'management' ? 'role-mgmt' : 'role-staff' ?>">
                            <?= e(ucfirst($user['role'])) ?>
                        </span>
                        <a href="logout.php" class="logout-link" title="Sign out">Logout</a>
                    </div>
                </nav>
            <?php endif; ?>
        </div>
    </header>
    <main class="container main-content">
