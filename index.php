<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$pdo = getDBConnection();
$user = currentUser();
$isMgmt = isManagement();

if ($isMgmt) {
    // MANAGEMENT VIEW: Organization-wide KPIs and full pipeline
    $statsStmt = $pdo->query("
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'Pending Review' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status IN ('In Discovery', 'In Development') THEN 1 ELSE 0 END) AS active,
            SUM(CASE WHEN status = 'Deployed' THEN 1 ELSE 0 END) AS deployed
        FROM project_requests
    ");
    $stats = $statsStmt->fetch();

    $requestsStmt = $pdo->query("SELECT * FROM project_requests ORDER BY created_at DESC");
    $requests = $requestsStmt->fetchAll();
    $pageTitle = 'Management Dashboard';
} else {
    // STAFF VIEW: Restricted access — only sees their own submitted requests
    $requestsStmt = $pdo->prepare("
        SELECT * FROM project_requests 
        WHERE user_id = :uid OR requester_email = :email 
        ORDER BY created_at DESC
    ");
    $requestsStmt->execute([
        ':uid'   => $user['id'],
        ':email' => $user['email']
    ]);
    $requests = $requestsStmt->fetchAll();
    $pageTitle = 'My AI Requests';
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['error']) && $_GET['error'] === 'restricted'): ?>
    <div class="alert alert-danger" role="alert">
        <strong>Access Restricted:</strong> The full executive dashboard, user directory, and triage controls are restricted to <strong>Management</strong> accounts.
    </div>
<?php endif; ?>

<?php if (isset($_GET['submitted'])): ?>
    <div class="alert alert-success" role="alert">
        <strong>Request Submitted!</strong> Your AI project proposal (<code><?= e($_GET['submitted']) ?></code>) has been logged into the AI Foundry pipeline.
    </div>
<?php endif; ?>

<?php if ($isMgmt): ?>
    <!-- ==================== MANAGEMENT DASHBOARD ==================== -->
    <section class="page-header">
        <div>
            <div class="access-tag">Management Access &bull; Full Organization Visibility</div>
            <h1>AI Project Pipeline Dashboard</h1>
            <p class="subtitle">Monitor organization-wide AI intake, triage pending proposals, and oversee delivery stages.</p>
        </div>
        <div class="header-actions">
            <a href="users.php" class="btn btn-outline">Manage Users</a>
            <a href="submit.php" class="btn btn-primary">+ Submit Project Request</a>
        </div>
    </section>

    <section class="stats-grid" aria-label="Pipeline Statistics">
        <div class="stat-card">
            <span class="stat-label">Total Requests</span>
            <span class="stat-value"><?= (int)($stats['total'] ?? 0) ?></span>
            <span class="stat-hint">All logged initiatives</span>
        </div>
        <div class="stat-card stat-pending">
            <span class="stat-label">Pending Review</span>
            <span class="stat-value"><?= (int)($stats['pending'] ?? 0) ?></span>
            <span class="stat-hint">Awaiting management triage</span>
        </div>
        <div class="stat-card stat-active">
            <span class="stat-label">In Discovery / Dev</span>
            <span class="stat-value"><?= (int)($stats['active'] ?? 0) ?></span>
            <span class="stat-hint">Active engineering builds</span>
        </div>
        <div class="stat-card stat-deployed">
            <span class="stat-label">Deployed</span>
            <span class="stat-value"><?= (int)($stats['deployed'] ?? 0) ?></span>
            <span class="stat-hint">Live in production</span>
        </div>
    </section>

<?php else: ?>
    <!-- ==================== STAFF RESTRICTED PORTAL ==================== -->
    <section class="page-header">
        <div>
            <div class="access-tag access-tag-staff">Staff Portal &bull; Personal Submissions Only</div>
            <h1>Welcome, <?= e($user['full_name']) ?></h1>
            <p class="subtitle">Submit new AI use-case proposals for <strong><?= e($user['department']) ?></strong> and track the review status of your own requests.</p>
        </div>
        <a href="submit.php" class="btn btn-primary">+ Submit New AI Request</a>
    </section>

    <div class="restricted-notice card">
        <div>
            <strong>Executive Dashboard Restricted</strong>
            <p>Organization-wide pipeline metrics and triage controls are limited to Management roles. Below are the requests you have submitted.</p>
        </div>
    </div>
<?php endif; ?>

<!-- Dynamic Requests Table (Full Pipeline for Management / Own Requests for Staff) -->
<section class="card pipeline-card">
    <div class="toolbar">
        <div class="search-box">
            <label for="searchInput" class="sr-only">Search requests</label>
            <input type="text" id="searchInput" placeholder="<?= $isMgmt ? 'Search all requests by title, ID, department, requester, or category...' : 'Search your requests by title, ID, or AI category...' ?>" autocomplete="off">
        </div>
        <div class="filter-group" role="group" aria-label="Filter by status">
            <button type="button" class="filter-pill active" data-status="ALL">All</button>
            <button type="button" class="filter-pill" data-status="Pending Review">Pending Review</button>
            <button type="button" class="filter-pill" data-status="In Discovery">In Discovery</button>
            <button type="button" class="filter-pill" data-status="In Development">In Development</button>
            <button type="button" class="filter-pill" data-status="Deployed">Deployed</button>
            <button type="button" class="filter-pill" data-status="Declined">Declined</button>
        </div>
    </div>

    <div class="table-meta">
        <span id="visibleCount">Showing <?= count($requests) ?> of <?= count($requests) ?> requests</span>
        <button type="button" id="resetFiltersBtn" class="link-btn hidden">Reset filters</button>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="requestsTable">
            <thead>
                <tr>
                    <th>Ref ID</th>
                    <th>Project Title</th>
                    <th>Department</th>
                    <th>AI Category</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="8" class="empty-cell">
                            No project requests found. <a href="submit.php">Submit your first AI request</a>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $req): ?>
                        <tr class="request-row" 
                            data-status="<?= e($req['status']) ?>"
                            data-search="<?= e(strtolower($req['reference_code'] . ' ' . $req['project_title'] . ' ' . $req['department'] . ' ' . $req['requester_name'] . ' ' . $req['ai_category'])) ?>">
                            <td class="mono-id"><?= e($req['reference_code']) ?></td>
                            <td>
                                <a href="request.php?id=<?= (int)$req['id'] ?>" class="row-title"><?= e($req['project_title']) ?></a>
                                <?php if ($isMgmt): ?>
                                    <div class="row-sub">by <?= e($req['requester_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($req['department']) ?></td>
                            <td><span class="tag-category"><?= e($req['ai_category']) ?></span></td>
                            <td><span class="prio-dot <?= getPriorityBadgeClass($req['priority']) ?>"><?= e($req['priority']) ?></span></td>
                            <td><span class="badge <?= getStatusBadgeClass($req['status']) ?>"><?= e($req['status']) ?></span></td>
                            <td class="date-cell"><?= date('d M Y', strtotime($req['created_at'])) ?></td>
                            <td class="text-right">
                                <a href="request.php?id=<?= (int)$req['id'] ?>" class="btn btn-outline btn-xs">
                                    <?= $isMgmt ? 'Triage / Manage' : 'View Details' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div id="noResultsMessage" class="empty-state hidden">
        <p>No AI project requests match your current search or status filter.</p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
