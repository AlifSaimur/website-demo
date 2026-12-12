<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$form = ['full_name' => '', 'email' => '', 'department' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name']  = trim($_POST['full_name'] ?? '');
    $form['email']      = trim($_POST['email'] ?? '');
    $form['department'] = trim($_POST['department'] ?? '');
    $password           = $_POST['password'] ?? '';

    if ($form['full_name'] === '') $errors[] = 'Full name is required.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid work email is required.';
    if ($form['department'] === '') $errors[] = 'Department is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';

    if (empty($errors)) {
        $pdo = getDBConnection();
        $check = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $check->execute([':email' => $form['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            // New public registrations default to 'staff' role; management promotes users in users.php
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password_hash, department, role)
                VALUES (:name, :email, :hash, :dept, 'staff')
            ");
            $stmt->execute([
                ':name'  => $form['full_name'],
                ':email' => $form['email'],
                ':hash'  => password_hash($password, PASSWORD_DEFAULT),
                ':dept'  => $form['department'],
            ]);
            header('Location: login.php?registered=1');
            exit;
        }
    }
}

$pageTitle = 'Register Staff Account';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="card auth-card">
        <div class="auth-header">
            <h1>Create Staff Account</h1>
            <p class="subtitle">Register to submit AI proposals and track your department's requests.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="auth-form">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Work Email</label>
                <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" required>
            </div>

            <div class="form-group">
                <label for="department">Department</label>
                <input type="text" id="department" name="department" value="<?= e($form['department']) ?>" placeholder="e.g., Operations, HR, Finance" required>
            </div>

            <div class="form-group">
                <label for="password">Password (min 6 chars)</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>

        <div class="auth-footer-links">
            Already have an account? <a href="login.php">Sign In</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
