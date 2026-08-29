<?php
require_once '../includes/init.php';

if (isAdminAuthenticated()) {
    redirect('dashboard.php');
}

include '../includes/header.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token mismatch. Please refresh the page and try again.';
    }

    $login = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '') {
        $errors[] = 'Please enter your email or username.';
    }

    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        $conn = connectDb();
        $sql = 'SELECT id, full_name, email, password_hash, role FROM admins WHERE (email = ? OR username = ?) AND status = "active" LIMIT 1';
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param('ss', $login, $login);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();
            $stmt->close();
            $conn->close();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role'] = $admin['role'];
                $_SESSION['admin_user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';

                redirect('dashboard.php');
            }

            $errors[] = 'Invalid email or password.';
        } else {
            $errors[] = 'Could not process login request.';
        }
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 p-4">
                <h2 class="fw-bold mb-3 text-center">Admin Login</h2>
                <p class="text-muted text-center mb-4">Sign in to access the dashboard.</p>

                <?php if (!empty($errors)) : ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error) : ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Email or username</label>
                        <input type="text" name="email" class="form-control" autocomplete="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <?php echo csrfField(); ?>
                    <button type="submit" class="btn btn-warning w-100 fw-semibold text-dark">Login</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
