<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();
$user = currentUser();

$errors = [];
$formData = [
    'project_title'     => '',
    'department'        => $user['department'],
    'requester_name'    => $user['full_name'],
    'requester_email'   => $user['email'],
    'ai_category'       => 'Generative AI / LLM',
    'priority'          => 'Medium',
    'problem_statement' => '',
    'expected_impact'   => '',
    'data_sources'      => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($formData as $key => $default) {
        $formData[$key] = trim($_POST[$key] ?? '');
    }

    if ($formData['project_title'] === '' || strlen($formData['project_title']) < 5) {
        $errors[] = 'Project title is required (minimum 5 characters).';
    }
    if ($formData['department'] === '') {
        $errors[] = 'Department or business unit is required.';
    }
    if ($formData['requester_name'] === '') {
        $errors[] = 'Requester name is required.';
    }
    if (!filter_var($formData['requester_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid work email address is required.';
    }
    if ($formData['problem_statement'] === '' || strlen($formData['problem_statement']) < 15) {
        $errors[] = 'Please provide a clear problem statement (at least 15 characters).';
    }
    if ($formData['expected_impact'] === '') {
        $errors[] = 'Expected business impact or success metric is required.';
    }

    $allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];
    if (!in_array($formData['priority'], $allowedPriorities, true)) {
        $formData['priority'] = 'Medium';
    }

    if (empty($errors)) {
        $pdo = getDBConnection();

        $maxIdStmt = $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM project_requests");
        $nextId = (int)$maxIdStmt->fetch()['next_id'];
        $refCode = sprintf('AIF-%s-%03d', date('Y'), $nextId);

        $insertStmt = $pdo->prepare("
            INSERT INTO project_requests 
            (reference_code, user_id, project_title, department, requester_name, requester_email, ai_category, priority, status, problem_statement, expected_impact, data_sources)
            VALUES 
            (:reference_code, :user_id, :project_title, :department, :requester_name, :requester_email, :ai_category, :priority, 'Pending Review', :problem_statement, :expected_impact, :data_sources)
        ");

        $insertStmt->execute([
            ':reference_code'    => $refCode,
            ':user_id'           => $user['id'],
            ':project_title'     => $formData['project_title'],
            ':department'        => $formData['department'],
            ':requester_name'    => $formData['requester_name'],
            ':requester_email'   => $formData['requester_email'],
            ':ai_category'       => $formData['ai_category'],
            ':priority'          => $formData['priority'],
            ':problem_statement' => $formData['problem_statement'],
            ':expected_impact'   => $formData['expected_impact'],
            ':data_sources'      => $formData['data_sources'] !== '' ? $formData['data_sources'] : null,
        ]);

        header('Location: index.php?submitted=' . urlencode($refCode));
        exit;
    }
}

$pageTitle = 'Submit New AI Request';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb">
    <a href="index.php">&larr; Back to <?= isManagement() ? 'Dashboard' : 'My Requests' ?></a>
</div>

<section class="page-header">
    <div>
        <h1>Submit AI Project Request</h1>
        <p class="subtitle">Propose a new automation, machine learning, or generative AI use case for AI Foundry evaluation.</p>
    </div>
</section>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>Please correct the following errors:</strong>
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="submit.php" class="card form-card" id="requestForm" novalidate>
    <div class="form-section">
        <h2>1. Project Overview</h2>
        <div class="form-grid">
            <div class="form-group full-width">
                <label for="project_title">Project Title <span class="req">*</span></label>
                <input type="text" id="project_title" name="project_title" value="<?= e($formData['project_title']) ?>" placeholder="e.g., Automated Supplier Onboarding Document Verification" required>
            </div>

            <div class="form-group">
                <label for="ai_category">AI Capability Category <span class="req">*</span></label>
                <select id="ai_category" name="ai_category">
                    <?php
                    $categories = [
                        'Generative AI / LLM',
                        'RAG / Knowledge Search',
                        'Predictive Analytics',
                        'Natural Language Processing',
                        'Computer Vision',
                        'Machine Learning / IoT',
                        'Intelligent Process Automation'
                    ];
                    foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $formData['ai_category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="priority">Business Priority <span class="req">*</span></label>
                <select id="priority" name="priority">
                    <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $prio): ?>
                        <option value="<?= e($prio) ?>" <?= $formData['priority'] === $prio ? 'selected' : '' ?>><?= e($prio) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="form-section">
        <h2>2. Requester Details</h2>
        <div class="form-grid">
            <div class="form-group">
                <label for="requester_name">Your Full Name <span class="req">*</span></label>
                <input type="text" id="requester_name" name="requester_name" value="<?= e($formData['requester_name']) ?>" required>
            </div>

            <div class="form-group">
                <label for="requester_email">Work Email <span class="req">*</span></label>
                <input type="email" id="requester_email" name="requester_email" value="<?= e($formData['requester_email']) ?>" required>
            </div>

            <div class="form-group full-width">
                <label for="department">Department / Business Unit <span class="req">*</span></label>
                <input type="text" id="department" name="department" value="<?= e($formData['department']) ?>" required>
            </div>
        </div>
    </div>

    <div class="form-section">
        <h2>3. Problem &amp; Value Definition</h2>
        <div class="form-grid">
            <div class="form-group full-width">
                <label for="problem_statement">Problem Statement <span class="req">*</span></label>
                <textarea id="problem_statement" name="problem_statement" rows="4" placeholder="Describe the current manual workflow, bottleneck, or pain point..." required><?= e($formData['problem_statement']) ?></textarea>
            </div>

            <div class="form-group full-width">
                <label for="expected_impact">Expected Business Impact &amp; KPIs <span class="req">*</span></label>
                <textarea id="expected_impact" name="expected_impact" rows="3" placeholder="Quantify time saved, cost reduction, accuracy gains, or revenue impact..." required><?= e($formData['expected_impact']) ?></textarea>
            </div>

            <div class="form-group full-width">
                <label for="data_sources">Available Data Sources (Optional)</label>
                <input type="text" id="data_sources" name="data_sources" value="<?= e($formData['data_sources']) ?>" placeholder="e.g., Salesforce CRM, PostgreSQL Warehouse, SharePoint PDFs">
            </div>
        </div>
    </div>

    <div class="form-actions">
        <a href="index.php" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">Submit Request to AI Foundry</button>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
