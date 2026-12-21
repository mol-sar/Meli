
<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/app/UserRepository.php';

$users = new UserRepository();

$errors = [];
$success = '';

$fullName = '';
$email = '';
$contact = '';
$address = '';
$postcode = '';
$city = '';
$state = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $contact = trim($_POST['contact_number'] ?? '');
    $address = trim($_POST['delivery_address'] ?? '');
    $postcode = trim($_POST['postcode'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Server-side validation
    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (!preg_match('/^[0-9]{10,11}$/', $contact)) {
        $errors[] = 'Enter a valid contact number (10-11 digits).';
    }

    if ($address === '') {
        $errors[] = 'Delivery address is required.';
    }

    if (!preg_match('/^[0-9]{5}$/', $postcode)) {
        $errors[] = 'Postcode must contain exactly 5 digits.';
    }

    if ($city === '') {
        $errors[] = 'City is required.';
    }

    if ($state === '') {
        $errors[] = 'Please select a state.';
    }

    if (strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Password must contain at least 8 characters, uppercase, lowercase, number and special character.';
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
                $errors[] = 'Registration failed. Please try again.';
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

        <label>Full Name</label>
        <input type="text" name="full_name"
               value="<?= e($fullName) ?>" required>

        <label>Email Address</label>
        <input type="email" name="email"
               value="<?= e($email) ?>" required>

        <label>Contact Number</label>
        <input type="tel" name="contact_number"
               value="<?= e($contact) ?>" required>

        <label>Delivery Address</label>
        <textarea name="delivery_address" required><?= e($address) ?></textarea>

        <label>Postcode</label>
        <input type="text" name="postcode"
               value="<?= e($postcode) ?>" maxlength="5" required>

        <label>City</label>
        <input type="text" name="city"
               value="<?= e($city) ?>" required>

        <label>State</label>
        <select name="state" required>
            <option value="">Select State</option>
            <?php
            $states = [
                'Johor', 'Kedah', 'Kelantan', 'Melaka',
                'Negeri Sembilan', 'Pahang', 'Penang',
                'Perak', 'Perlis', 'Sabah', 'Sarawak',
                'Selangor', 'Terengganu',
                'Kuala Lumpur', 'Putrajaya', 'Labuan'
            ];
            foreach ($states as $s):
            ?>
                <option value="<?= e($s) ?>"
                    <?= $state === $s ? 'selected' : '' ?>>
                    <?= e($s) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Password</label>
        <input type="password" name="password" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" required>

        <button type="submit">Create Account</button>

    </form>

    <p>Already have an account?
        <a href="login.php">Login here</a>
    </p>

</div>

</body>
</html>