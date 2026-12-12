<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$pdo = getDBConnection();
$user = currentUser();
$isMgmt = isManagement();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Fetch request record first to verify ownership / access
$stmt = $pdo->prepare("SELECT * FROM project_requests WHERE id = :id");
$stmt->execute([':id' => $id]);
$request = $stmt->fetch();

if (!$request) {
    header('Location: index.php');
    exit;
}

// Access Guard: Non-management users can ONLY view their own submissions
$isOwner = ((int)$request['user_id'] === $user['id']) || (strcasecmp($request['requester_email'], $user['email']) === 0);
if (!$isMgmt && !$isOwner) {
    header('Location: index.php?error=restricted');
    exit;
}

$updateSuccess = false;
$updateError = '';

// Handle status & reviewer notes update — STRICTLY MANAGEMENT ONLY
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    if (!$isMgmt) {
        header('Location: index.php?error=restricted');
        exit;
    }

    $newStatus = $_POST['status'] ?? '';
    $reviewerNotes = trim($_POST['reviewer_notes'] ?? '');
    $validStatuses = ['Pending Review', 'In Discovery', 'In Development', 'Deployed', 'Declined'];

    if (in_array($newStatus, $validStatuses, true)) {
        $updStmt = $pdo->prepare("
            UPDATE project_requests 
            SET status = :status, reviewer_notes = :notes 
            WHERE id = :id
        ");
        $updStmt->execute([
            ':status' => $newStatus,
            ':notes'  => $reviewerNotes !== '' ? $reviewerNotes : null,
            ':id'     => $id
        ]);
        $updateSuccess = true;

        // Refresh record
        $stmt->execute([':id' => $id]);
        $request = $stmt->fetch();
    } else {
        $updateError = 'Invalid status selected.';
    }
}

$pageTitle = $request['reference_code'] . ' — ' . $request['project_title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb">
    <a href="index.php">&larr; Back to <?= $isMgmt ? 'Management Dashboard' : 'My Requests' ?></a>
</div>

<?php if ($updateSuccess): ?>
    <div class="alert alert-success">
        <strong>Pipeline Updated!</strong> Request status and management triage notes have been saved.
    </div>
<?php endif; ?>

<?php if ($updateError !== ''): ?>
    <div class="alert alert-danger"><?= e($updateError) ?></div>
<?php endif; ?>

<section class="detail-header card">
    <div class="detail-title-row">
        <div>
            <div class="detail-meta-top">
                <span class="mono-id"><?= e($request['reference_code']) ?></span>
                <span class="badge <?= getStatusBadgeClass($request['status']) ?>"><?= e($request['status']) ?></span>
                <span class="prio-dot <?= getPriorityBadgeClass($request['priority']) ?>"><?= e($request['priority']) ?> Priority</span>
            </div>
            <h1><?= e($request['project_title']) ?></h1>
        </div>
    </div>
    <div class="detail-info-bar">
        <div><strong>Department:</strong> <?= e($request['department']) ?></div>
        <div><strong>Requester:</strong> <?= e($request['requester_name']) ?> (<a href="mailto:<?= e($request['requester_email']) ?>"><?= e($request['requester_email']) ?></a>)</div>
        <div><strong>Category:</strong> <?= e($request['ai_category']) ?></div>
        <div><strong>Submitted:</strong> <?= date('d M Y, H:i', strtotime($request['created_at'])) ?></div>
    </div>
</section>

<div class="detail-grid">
    <!-- Left Column: Business Case -->
    <div class="detail-main">
        <section class="card detail-section">
            <h2>Problem Statement</h2>
            <p class="prose"><?= nl2br(e($request['problem_statement'])) ?></p>
        </section>

        <section class="card detail-section">
            <h2>Expected Business Impact</h2>
            <p class="prose"><?= nl2br(e($request['expected_impact'])) ?></p>
        </section>

        <section class="card detail-section">
            <h2>Data Sources &amp; Inputs</h2>
            <?php if (!empty($request['data_sources'])): ?>
                <p class="prose"><?= e($request['data_sources']) ?></p>
            <?php else: ?>
                <p class="muted">No specific data sources listed yet.</p>
            <?php endif; ?>
        </section>
    </div>

    <!-- Right Column: Triage Controls (Management) vs. Read-Only Status Feedback (Staff) -->
    <aside class="detail-sidebar">
        <section class="card triage-card">
            <?php if ($isMgmt): ?>
                <h2>Management Triage</h2>
                <p class="sidebar-hint">Update lifecycle stage and record governance or engineering feedback.</p>

                <form method="POST" action="request.php?id=<?= (int)$request['id'] ?>">
                    <input type="hidden" name="action" value="update_status">

                    <div class="form-group">
                        <label for="status">Pipeline Stage</label>
                        <select id="status" name="status">
                            <?php foreach (['Pending Review', 'In Discovery', 'In Development', 'Deployed', 'Declined'] as $st): ?>
                                <option value="<?= e($st) ?>" <?= $request['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="reviewer_notes">Management / Triage Notes</label>
                        <textarea id="reviewer_notes" name="reviewer_notes" rows="5" placeholder="Add feasibility notes, assigned lead, or next steps..."><?= e($request['reviewer_notes'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Save Status Update</button>
                </form>
            <?php else: ?>
                <h2>Review Status</h2>
                <p class="sidebar-hint">Only Management users can modify pipeline stages.</p>
                <div class="readonly-status-box">
                    <div class="readonly-label">Current Stage</div>
                    <span class="badge <?= getStatusBadgeClass($request['status']) ?>"><?= e($request['status']) ?></span>

                    <div class="readonly-label" style="margin-top: 1rem;">Management Feedback</div>
                    <?php if (!empty($request['reviewer_notes'])): ?>
                        <p class="prose"><?= nl2br(e($request['reviewer_notes'])) ?></p>
                    <?php else: ?>
                        <p class="muted">No management notes posted yet.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="audit-footer">
                Last updated: <?= date('d M Y, H:i', strtotime($request['updated_at'])) ?>
            </div>
        </section>
    </aside>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
