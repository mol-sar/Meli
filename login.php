<?php
// File: login.php
// Author: Sharifah Nur Farahin Binti Wan Bujang (106292)
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/app/UserRepository.php';

$users = new UserRepository();
$error = '';
$message = '';

if(isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $message = 'You have successfully logged out.';
}

if(isset($_GET['registered']) && $_GET['registered'] === '1') {
    $message = 'Your account has been registered successfully. Please login.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if(!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {

        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $user = $users->findByEmail($email);

        if ($user && password_verify($password, $user['password'])) {
            if ((int)$user['account_status'] !== 1) {
                $error = 'Your account is inactive.';
            } else {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'admin'){
                    header('Location: admin/index.php');
                } else {
                    header('Location: index.php');
                }

                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Meli</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

<div class="auth-container">
    <h2>Login to Meli</h2>

    <?php if ($message): ?>
        <p style = "color: green;">
            <?= e($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Login</button>
    </form>

    <p>Don't have an account?
        <a href="register.php">Register here</a>
    </p>
</div>

</body>
</html>