<?php

declare(strict_types=1);

require 'db.php';
require 'helpers.php';

session_start();
csrf_check();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $field         = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    $name          = $field('name');
    $email         = $field('email');
    $password      = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $contactNumber = $field('contactNumber');
    $address       = $field('address');

    if ($name === '' || $email === '' || $contactNumber === '' || $address === '') {
        $error = 'Please fill in every field.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else try {
        $stmt = $pdo->prepare(
            'INSERT INTO user (Name, Password, ContactNumber, Address, Email, Owned_pets)
             VALUES (?, ?, ?, ?, ?, 0)'
        );
        $stmt->execute([$name, password_hash($password, PASSWORD_DEFAULT), $contactNumber, $address, $email]);
        redirect('login.php');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = $e->getCode() === '23000'
            ? 'An account with that email already exists.'
            : 'Could not register. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — PawsAndQueries</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include 'homeheader.php'; ?>

<div class="container d-flex align-items-center justify-content-center py-5">
    <div class="card shadow-sm" style="width: 420px;">
        <div class="card-body p-4">
            <h2 class="text-center mb-4">Create an Account</h2>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="name" class="form-label">Name</label>
                    <input type="text" class="form-control" id="name" name="name" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                </div>
                <div class="mb-3">
                    <label for="contactNumber" class="form-label">Contact Number</label>
                    <input type="text" class="form-control" id="contactNumber" name="contactNumber" required>
                </div>
                <div class="mb-3">
                    <label for="address" class="form-label">Address</label>
                    <input type="text" class="form-control" id="address" name="address" required>
                </div>
                <button type="submit" class="btn btn-dark w-100">Register</button>
            </form>

            <a href="login.php" class="d-block text-center mt-3">Already have an account? Login here</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
