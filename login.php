<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(SITE_URL . (isAdmin() ? '/admin/index.php' : '/index.php'));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = 'Email and password are required.';
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res  = $stmt->get_result();
        $user = $res->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['success']   = 'Welcome back, ' . $user['name'] . '!';

            $redirect = $_SESSION['redirect_after_login'] ?? null;
            unset($_SESSION['redirect_after_login']);

            redirect($redirect ?? (isAdmin() ? SITE_URL . '/admin/index.php' : SITE_URL . '/index.php'));
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<main class="auth-page d-flex align-items-center min-vh-100 py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-lg border-0 rounded-4">
                    <div class="card-body p-5">
                        <!-- Logo -->
                        <div class="text-center mb-4">
                            <div class="auth-icon mx-auto mb-3">
                                <i class="fa-solid fa-bowl-food"></i>
                            </div>
                            <h2 class="fw-bold"><?= SITE_NAME ?></h2>
                            <p class="text-muted">Sign in to your account</p>
                        </div>

                        <!-- Errors -->
                        <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger rounded-3">
                            <?php foreach ($errors as $e): ?>
                                <div><i class="fa-solid fa-circle-exclamation me-1"></i><?= htmlspecialchars($e) ?></div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Form -->
                        <form method="POST" novalidate id="loginForm">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fa-solid fa-envelope text-muted"></i>
                                    </span>
                                    <input type="email" name="email"
                                           class="form-control border-start-0 ps-0"
                                           placeholder="you@example.com"
                                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                           required>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fa-solid fa-lock text-muted"></i>
                                    </span>
                                    <input type="password" name="password" id="passwordField"
                                           class="form-control border-start-0 border-end-0 ps-0"
                                           placeholder="••••••••" required>
                                    <button class="btn btn-light border" type="button" id="togglePwd">
                                        <i class="fa-solid fa-eye text-muted" id="eyeIcon"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                                    <i class="fa-solid fa-right-to-bracket me-2"></i>Sign In
                                </button>
                            </div>
                        </form>

                        <!-- Quick demo logins -->
                        <div class="mt-3 p-3 bg-light rounded-3 small">
                            <strong>Demo Accounts:</strong><br>
                            Admin: <code>admin@foodorder.com</code> / <code>Admin@123</code><br>
                            <span class="text-muted">(Register for a customer account)</span>
                        </div>

                        <div class="text-center mt-4 text-muted small">
                            Don't have an account?
                            <a href="<?= SITE_URL ?>/register.php" class="fw-semibold text-decoration-none">Create one</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.getElementById('togglePwd').addEventListener('click', function () {
    const f = document.getElementById('passwordField');
    const e = document.getElementById('eyeIcon');
    if (f.type === 'password') { f.type = 'text';     e.classList.replace('fa-eye','fa-eye-slash'); }
    else                       { f.type = 'password'; e.classList.replace('fa-eye-slash','fa-eye'); }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
