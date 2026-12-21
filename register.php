<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/app/UserRepository.php';

$users = new UserRepository();

$errors = [];

$fullName = '';
$email = '';
$contact = '';
$address = '';
$postcode = '';
$city = '';
$state = '';

$states = [
            'Johor', 'Kedah', 'Kelantan', 'Melaka', 
            'Negeri Sembilan', 'Pahang', 'Penang', 
            'Perak', 'Perlis', 'Sabah', 'Sarawak',
            'Selangor', 'Terengganu', 'Kuala Lumpur',
            'Putrajaya', 'Labuan'
        ];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if(!verifyCsrfToken($_POST['full_name'] ?? '')) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $contact = trim($_POST['contact_number'] ?? '');
    $address = trim($_POST['delivery_address'] ?? '');
    $postcode = trim($_POST['postcode'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!preg_match("/^[\p{L}\s'.@\/-]{3,100}$/u", $fullName)) {
        $errors[] = 'Full name must contain 3-100 characters and only letters, spaces and allowed punctuation.';
    }

    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address (maximum 100 characters).';
    }

    if (!preg_match('/^(?:01[0-9]{10,11}|\+601[0-9]{8,9})$/', $contact)) {
        $errors[] = 'Enter a valid contact number (10-11 digits).';
    }

    if (strlen($address) < 10 || strlen($address) > 200) {
        $errors[] = 'Delivery address must contain 10-200 characters.';
    }

    if (!preg_match('/^[0-9]{5}$/', $postcode)) {
        $errors[] = 'Postcode must contain exactly 5 digits.';
    }

    if ($city === '') {
        $errors[] = 'City is required.';
    }

    if (!in_array($state, $states, true)) {
        $errors[] = 'Please select a state.';
    }

    if (strlen($password) < 10 ||
        strlen($password) > 64 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Password must be 10-64 characters and contain uppercase, lowercase, number and special character.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {

        if ($users->findByEmail($email)) {
            $errors[] = 'This email is already registered.';
        } else {
            try {
                $users->register([
                    'full_name' => $fullName,
                    'email' => $email,
                    'contact_number' => $contact,
                    'delivery_address' => $address,
                    'postcode' => $postcode,
                    'city' => $city,
                    'state' => $state,
                    'password' => $password
                ]);

                header('Location: login.php?registered=1');
                exit;

            } catch (PDOException $e) {
                if($e->getCode() === '23000') {
                    $errors[] = 'This email is already registered.';
                } else {
                $errors[] = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Meli</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

<div class="auth-container">

    <h1>Create Your Meli Account</h1>
    <p>Join Meli and start exploring Sarawak traditional fashion.</p>

    <?php foreach ($errors as $error): ?>
        <p class="error">
            <?= e($error) ?>
        </p>
    <?php endforeach; ?>

    <form method="POST" action="">

        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <label>Full Name</label>
        <input type="text" name="full_name"
               value="<?= e($fullName) ?>" 
               minlength="3" maxlength="100" required>

        <label>Email Address</label>
        <input type="email" name="email"
               value="<?= e($email) ?>" 
               maxlength= "100" required>

        <label>Contact Number</label>
        <input type="tel" name="contact_number"
               value="<?= e($contact) ?>" 
               pattern="(01[0-9]{8,9}|\+601[0-9]{8,9})"
               placeholder= "0123456789" required>

        <label>Delivery Address</label>
        <textarea name="delivery_address" 
        minlength= "10" maxlength= "200"
        required><?= e($address) ?></textarea>

        <label>Postcode</label>
        <input type="text" name="postcode"
               value="<?= e($postcode) ?>" 
               pattern = "[0-9]{5}" maxlength="5" required>

        <label>City</label>
        <input type="text" name="city"
               value="<?= e($city) ?>" required>

        <label>State</label>
        <select name="state" required>
            <option value="">Select State</option>
            <?php 
            foreach ($states as $s):
            ?>
                <option value="<?= e($s) ?>"
                    <?= $state === $s ? 'selected' : '' ?>>
                    <?= e($s) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Password</label>
        <input type="password" name="password" 
        minlength= "10" maxlength= "64" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password"
        minlength= "10" maxlength= "64" required>

        <button type="submit">Create Account</button>

    </form>

    <p>Already have an account?
        <a href="login.php">Login here</a>
    </p>

</div>

</body>
</html>