<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['name']     ?? '');
    $email    = sanitize($_POST['email']    ?? '');
    $phone    = sanitize($_POST['phone']    ?? '');
    $address  = sanitize($_POST['address']  ?? '');
    $password = $_POST['password']  ?? '';
    $confirm  = $_POST['confirm']   ?? '';

    // Validation
    if (strlen($name) < 2)                              $errors[] = 'Name must be at least 2 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))     $errors[] = 'Please enter a valid email address.';
    if (strlen($password) < 6)                          $errors[] = 'Password must be at least 6 characters.';
    if (!preg_match('/[A-Z]/', $password))              $errors[] = 'Password must include at least one uppercase letter.';
    if (!preg_match('/[0-9]/', $password))              $errors[] = 'Password must include at least one number.';
    if ($password !== $confirm)                         $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        // Check duplicate email
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins  = $conn->prepare("INSERT INTO users (name, email, password, phone, address) VALUES (?,?,?,?,?)");
            $ins->bind_param('sssss', $name, $email, $hash, $phone, $address);
            $ins->execute();
            $newId = $conn->insert_id;
            $ins->close();

            $_SESSION['user_id']   = $newId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_role'] = 'customer';
            $_SESSION['success']   = 'Account created! Welcome to ' . SITE_NAME . ', ' . $name . '!';
            redirect(SITE_URL . '/index.php');
        }
        $stmt->close();
    }
}

$pageTitle = 'Create Account';
require_once __DIR__ . '/includes/header.php';
?>

<main class="auth-page d-flex align-items-center min-vh-100 py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="card shadow-lg border-0 rounded-4">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <div class="auth-icon mx-auto mb-3">
                                <i class="fa-solid fa-user-plus"></i>
                            </div>
                            <h2 class="fw-bold">Create Account</h2>
                            <p class="text-muted">Join <?= SITE_NAME ?> today!</p>
                        </div>

                        <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger rounded-3">
                            <?php foreach ($errors as $e): ?>
                                <div><i class="fa-solid fa-circle-exclamation me-1"></i><?= htmlspecialchars($e) ?></div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <form method="POST" id="registerForm" novalidate>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fa-solid fa-user text-muted"></i>
                                    </span>
                                    <input type="text" name="name" class="form-control border-start-0 ps-0"
                                           placeholder="John Doe"
                                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fa-solid fa-envelope text-muted"></i>
                                    </span>
                                    <input type="email" name="email" class="form-control border-start-0 ps-0"
                                           placeholder="you@example.com"
                                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Phone Number</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fa-solid fa-phone text-muted"></i>
                                    </span>
                                    <input type="tel" name="phone" class="form-control border-start-0 ps-0"
                                           placeholder="+1 (555) 000-0000"
                                           value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Delivery Address</label>
                                <textarea name="address" class="form-control" rows="2"
                                          placeholder="123 Main St, City, State"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0">
                                            <i class="fa-solid fa-lock text-muted"></i>
                                        </span>
                                        <input type="password" name="password" id="pwdField"
                                               class="form-control border-start-0 border-end-0 ps-0"
                                               placeholder="Min 6 chars" required>
                                        <button class="btn btn-light border" type="button" onclick="toggleField('pwdField','eye1')">
                                            <i class="fa-solid fa-eye text-muted" id="eye1"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0">
                                            <i class="fa-solid fa-lock text-muted"></i>
                                        </span>
                                        <input type="password" name="confirm" id="cfmField"
                                               class="form-control border-start-0 border-end-0 ps-0"
                                               placeholder="Repeat password" required>
                                        <button class="btn btn-light border" type="button" onclick="toggleField('cfmField','eye2')">
                                            <i class="fa-solid fa-eye text-muted" id="eye2"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Password strength -->
                            <div class="mb-4" id="strengthBar" style="display:none">
                                <div class="progress" style="height:4px">
                                    <div class="progress-bar" id="strengthFill" role="progressbar"></div>
                                </div>
                                <small id="strengthLabel" class="text-muted"></small>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                                    <i class="fa-solid fa-user-plus me-2"></i>Create Account
                                </button>
                            </div>
                        </form>

                        <div class="text-center mt-4 text-muted small">
                            Already have an account?
                            <a href="<?= SITE_URL ?>/login.php" class="fw-semibold text-decoration-none">Sign in</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function toggleField(fieldId, iconId) {
    const f = document.getElementById(fieldId);
    const e = document.getElementById(iconId);
    if (f.type === 'password') { f.type = 'text';     e.classList.replace('fa-eye','fa-eye-slash'); }
    else                       { f.type = 'password'; e.classList.replace('fa-eye-slash','fa-eye'); }
}

const pwdInput = document.getElementById('pwdField');
pwdInput.addEventListener('input', function () {
    const val = this.value;
    const bar  = document.getElementById('strengthBar');
    const fill = document.getElementById('strengthFill');
    const lbl  = document.getElementById('strengthLabel');
    if (!val) { bar.style.display = 'none'; return; }
    bar.style.display = 'block';
    let score = 0;
    if (val.length >= 6)              score++;
    if (val.length >= 10)             score++;
    if (/[A-Z]/.test(val))            score++;
    if (/[0-9]/.test(val))            score++;
    if (/[^A-Za-z0-9]/.test(val))     score++;
    const levels = [
        { w:'20%',  cls:'bg-danger',  txt:'Very Weak' },
        { w:'40%',  cls:'bg-warning', txt:'Weak' },
        { w:'60%',  cls:'bg-info',    txt:'Fair' },
        { w:'80%',  cls:'bg-primary', txt:'Strong' },
        { w:'100%', cls:'bg-success', txt:'Very Strong' }
    ];
    const l = levels[score - 1] || levels[0];
    fill.style.width = l.w;
    fill.className   = 'progress-bar ' + l.cls;
    lbl.textContent  = l.txt;
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
