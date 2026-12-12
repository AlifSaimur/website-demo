<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$pdo = getDBConnection();
$error = '';
$email = '';

// Handle 1-click demo account switch or standard login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['demo_user_id'])) {
        $demoId = (int)$_POST['demo_user_id'];
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $demoId]);
        $userRow = $stmt->fetch();
        if ($userRow) {
            loginUser($userRow);
            header('Location: index.php');
            exit;
        }
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = 'Please enter both your email address and password.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $userRow = $stmt->fetch();

            if ($userRow && password_verify($password, $userRow['password_hash'])) {
                loginUser($userRow);
                header('Location: index.php');
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}

// Fetch demo accounts for quick testing panel
$demoUsers = $pdo->query("SELECT id, full_name, email, department, role FROM users ORDER BY role DESC, id ASC")->fetchAll();

$pageTitle = 'Sign In';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="card auth-card">
        <div class="auth-header">
            <span class="brand-icon auth-logo">⚡</span>
            <h1>Sign in to AI Foundry</h1>
            <p class="subtitle">Access the AI intake portal or management pipeline based on your assigned role.</p>
        </div>

        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success">Account created! You can now sign in below.</div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="auth-form">
            <div class="form-group">
                <label for="email">Work Email</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="admin@aifoundry.local" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <div class="auth-footer-links">
            Don't have an account? <a href="register.php">Create a Staff Account</a>
        </div>

        <!-- Quick Demo Login Panel for Presentation/Testing -->
        <div class="demo-panel">
            <div class="demo-panel-title">Quick Demo Login (Password: <code>password123</code>)</div>
            <div class="demo-grid">
                <?php foreach ($demoUsers as $du): ?>
                    <form method="POST" action="login.php" class="demo-item-form">
                        <input type="hidden" name="demo_user_id" value="<?= (int)$du['id'] ?>">
                        <button type="submit" class="demo-account-btn">
                            <div class="demo-account-top">
                                <strong><?= e($du['full_name']) ?></strong>
                                <span class="role-badge <?= $du['role'] === 'management' ? 'role-mgmt' : 'role-staff' ?>">
                                    <?= e(ucfirst($du['role'])) ?>
                                </span>
                            </div>
                            <div class="demo-account-meta"><?= e($du['department']) ?> &bull; <?= e($du['email']) ?></div>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
