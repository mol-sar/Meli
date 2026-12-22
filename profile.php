<?php
// File: profile.php
// Author: Sharifah Nur Farahin Binti Wan Bujang (106292)
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/app/UserRepository.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'member') {
    header('Location: admin/index.php');
    exit;
}

$users = new UserRepository();
$user = $users->findById((int) $_SESSION['user_id']);

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

$errors = [];
$message = '';

$fullName = $user['full_name'];
$contact = $user['contact_number'];
$address = $user['delivery_address'];
$postcode = $user['postcode'];
$city = $user['city'];
$state = $user['state'];

$states = [
    'Johor', 'Kedah', 'Kelantan', 'Melaka',
    'Negeri Sembilan', 'Pahang', 'Penang',
    'Perak', 'Perlis', 'Sabah', 'Sarawak',
    'Selangor', 'Terengganu', 'Kuala Lumpur',
    'Putrajaya', 'Labuan'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request. Please refresh the page.';
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $contact = trim($_POST['contact_number'] ?? '');
    $address = trim($_POST['delivery_address'] ?? '');
    $postcode = trim($_POST['postcode'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');

    if (!preg_match("/^[\p{L} .'\-@\/]{3,100}$/u", $fullName)) {
        $errors[] = 'Full name must contain 3-100 characters and only allowed characters.';
    }

    if (!preg_match('/^(?:01[0-9]{8,9}|\+601[0-9]{8,9})$/', $contact)) {
        $errors[] = 'Enter a valid Malaysian mobile number.';
    }

    if (strlen($address) < 10 || strlen($address) > 200) {
        $errors[] = 'Address must contain 10-200 characters.';
    }

    if (!preg_match('/^[0-9]{5}$/', $postcode)) {
        $errors[] = 'Postcode must contain exactly 5 digits.';
    }

    if (strlen($city) < 1 || strlen($city) > 80) {
        $errors[] = 'City is required and must not exceed 80 characters.';
    }

    if (!in_array($state, $states, true)) {
        $errors[] = 'Please select a valid state.';
    }

    if (empty($errors)) {

        if ($users->updateProfile((int) $_SESSION['user_id'], [
            'full_name' => $fullName,
            'contact_number' => $contact,
            'delivery_address' => $address,
            'postcode' => $postcode,
            'city' => $city,
            'state' => $state
        ])) {

            $_SESSION['full_name'] = $fullName;

            $message = 'Your profile has been updated successfully.';

        } else {
            $errors[] = 'Unable to update profile. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Meli</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

<div class="auth-container">

    <h1>My Profile</h1>
    <p>Manage your personal information.</p>

    <?php if ($message): ?>
        <p style="color: green;">
            <?= e($message) ?>
        </p>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <p class="error">
            <?= e($error) ?>
        </p>
    <?php endforeach; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= e(csrfToken()) ?>">

        <label>Email Address</label>
        <input type="email"
               value="<?= e($user['email']) ?>"
               disabled>

        <label>Full Name</label>
        <input type="text" name="full_name"
               value="<?= e($fullName) ?>"
               minlength="3" maxlength="100" required>

        <label>Contact Number</label>
        <input type="tel" name="contact_number"
               value="<?= e($contact) ?>"
               pattern="(01[0-9]{8,9}|\+601[0-9]{8,9})"
               required>

        <label>Delivery Address</label>
        <textarea name="delivery_address"
                  minlength="10" maxlength="200"
                  required><?= e($address) ?></textarea>

        <label>Postcode</label>
        <input type="text" name="postcode"
               value="<?= e($postcode) ?>"
               pattern="[0-9]{5}" maxlength="5" required>

        <label>City</label>
        <input type="text" name="city"
               value="<?= e($city) ?>"
               maxlength="80" required>

        <label>State</label>
        <select name="state" required>
            <option value="">Select State</option>

            <?php foreach ($states as $s): ?>
                <option value="<?= e($s) ?>"
                    <?= $state === $s ? 'selected' : '' ?>>
                    <?= e($s) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Update Profile</button>

    </form>

    <p>
        <a href="index.php">Back to Home</a>
    </p>

</div>

</body>
</html>
