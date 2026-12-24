<?php

declare(strict_types=1);

require 'db.php';
require 'helpers.php';

session_start();
csrf_check();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    // Try the admin table first, then the user table.
    $stmt = $pdo->prepare('SELECT * FROM admin WHERE Email = ?');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['Password'])) {
        session_regenerate_id(true);
        // Drop any earlier login, and keep the password hash out of the session
        $_SESSION = [];
        $_SESSION['admin'] = ['Username' => $admin['Username']];
        redirect('admin_approval.php');
    }

    $stmt = $pdo->prepare('SELECT * FROM user WHERE Email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['Password'])) {
        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['user'] = ['User_id' => $user['User_id']];
        redirect('my_pets.php');
    }

    $error = 'Invalid login credentials.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — PawsAndQueries</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include 'homeheader.php'; ?>

<div class="container d-flex align-items-center justify-content-center py-5">
    <div class="card shadow-sm" style="width: 400px;">
        <div class="card-body p-4">
            <h2 class="text-center mb-4">Login</h2>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-dark w-100">Login</button>
            </form>

            <a href="register.php" class="d-block text-center mt-3">Don't have an account? Register here</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
