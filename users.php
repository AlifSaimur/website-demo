<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireManagement();

$pdo = getDBConnection();
$currentUser = currentUser();
$flash = '';
$flashType = 'success';

// Handle role change or adding a new user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_role') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $newRole = $_POST['role'] ?? '';

        if ($targetId === $currentUser['id']) {
            $flash = 'You cannot demote your own active management session.';
            $flashType = 'danger';
        } elseif (in_array($newRole, ['staff', 'management'], true)) {
            $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE id = :id");
            $stmt->execute([':role' => $newRole, ':id' => $targetId]);
            $flash = 'User role updated successfully.';
        }
    } elseif ($action === 'create_user') {
        $fullName   = trim($_POST['full_name'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $role       = in_array($_POST['role'] ?? '', ['staff', 'management'], true) ? $_POST['role'] : 'staff';
        $password   = $_POST['password'] ?? 'password123';

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $department === '') {
            $flash = 'Please provide valid name, email, and department.';
            $flashType = 'danger';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, email, password_hash, department, role)
                    VALUES (:name, :email, :hash, :dept, :role)
                ");
                $stmt->execute([
                    ':name'  => $fullName,
                    ':email' => $email,
                    ':hash'  => password_hash($password, PASSWORD_DEFAULT),
                    ':dept'  => $department,
                    ':role'  => $role,
                ]);
                $flash = "User account created for {$fullName} ({$role}).";
            } catch (PDOException $e) {
                $flash = 'A user with that email address already exists.';
                $flashType = 'danger';
            }
        }
    }
}

$users = $pdo->query("
    SELECT u.*, COUNT(pr.id) AS request_count
    FROM users u
    LEFT JOIN project_requests pr ON pr.user_id = u.id
    GROUP BY u.id
    ORDER BY u.role DESC, u.created_at ASC
")->fetchAll();

$pageTitle = 'Users & Role Management';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb">
    <a href="index.php">&larr; Back to Management Dashboard</a>
</div>

<section class="page-header">
    <div>
        <div class="access-tag">Management Only</div>
        <h1>Users &amp; Role Permissions</h1>
        <p class="subtitle">Manage registered staff and control who has Management access to the AI Foundry dashboard.</p>
    </div>
</section>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= $flashType ?>"><?= e($flash) ?></div>
<?php endif; ?>

<div class="users-layout">
    <!-- User Directory Table -->
    <section class="card pipeline-card">
        <div class="table-meta">
            <span>Total Registered Users: <strong><?= count($users) ?></strong></span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Department</th>
                        <th>Requests</th>
                        <th>Role</th>
                        <th class="text-right">Access Control</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="row-title"><?= e($u['full_name']) ?> <?= (int)$u['id'] === $currentUser['id'] ? '(You)' : '' ?></div>
                                <div class="row-sub"><?= e($u['email']) ?></div>
                            </td>
                            <td><?= e($u['department']) ?></td>
                            <td><?= (int)$u['request_count'] ?></td>
                            <td>
                                <span class="role-badge <?= $u['role'] === 'management' ? 'role-mgmt' : 'role-staff' ?>">
                                    <?= e(ucfirst($u['role'])) ?>
                                </span>
                            </td>
                            <td class="text-right">
                                <?php if ((int)$u['id'] === $currentUser['id']): ?>
                                    <span class="muted">Active Admin</span>
                                <?php else: ?>
                                    <form method="POST" action="users.php" class="inline-role-form">
                                        <input type="hidden" name="action" value="update_role">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <select name="role" aria-label="Role for <?= e($u['full_name']) ?>">
                                            <option value="staff" <?= $u['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                                            <option value="management" <?= $u['role'] === 'management' ? 'selected' : '' ?>>Management</option>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-xs">Update</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Add User Card -->
    <aside class="card triage-card">
        <h2>Add New User</h2>
        <p class="sidebar-hint">Provision a new Staff or Management account directly.</p>
        <form method="POST" action="users.php">
            <input type="hidden" name="action" value="create_user">

            <div class="form-group">
                <label for="new_full_name">Full Name</label>
                <input type="text" id="new_full_name" name="full_name" required>
            </div>

            <div class="form-group">
                <label for="new_email">Work Email</label>
                <input type="email" id="new_email" name="email" required>
            </div>

            <div class="form-group">
                <label for="new_department">Department</label>
                <input type="text" id="new_department" name="department" required>
            </div>

            <div class="form-group">
                <label for="new_role">System Role</label>
                <select id="new_role" name="role">
                    <option value="staff">Staff (Submit &amp; View Own)</option>
                    <option value="management">Management (Full Dashboard &amp; Triage)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="new_password">Initial Password</label>
                <input type="text" id="new_password" name="password" value="password123" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Create User Account</button>
        </form>
    </aside>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
