<?php
declare(strict_types=1);

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: quizzes.php');
    exit;
}

$name = '';
$email = '';
$role = 'student';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $csrf = $_POST['csrf_token'] ?? null;

    // Public registration always assigns 'student' to prevent privilege escalation.
    $role = 'student';

    if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
        $errors[] = 'Invalid form token. Please refresh and try again.';
    }

    if ($name === '' || mb_strlen($name) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $check = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
        if ($check) {
            mysqli_stmt_bind_param($check, 's', $email);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            if (mysqli_stmt_num_rows($check) > 0) {
                $errors[] = 'That email address is already registered.';
            }
            mysqli_stmt_close($check);
        } else {
            $errors[] = 'Unable to verify existing accounts.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = mysqli_prepare(
            $conn,
            'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
        );
        if ($insert) {
            mysqli_stmt_bind_param($insert, 'ssss', $name, $email, $hash, $role);
            if (mysqli_stmt_execute($insert)) {
                mysqli_stmt_close($insert);
                header('Location: login.php?registered=1');
                exit;
            }
            $errors[] = 'Registration failed. Please try again.';
            mysqli_stmt_close($insert);
        } else {
            $errors[] = 'Unable to save account right now.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - QuizLah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
  <main class="container py-5 auth-container">
    <div class="card shadow-sm page-card">
      <div class="card-body p-4">
        <h1 class="h4 mb-3">Create QuizLah Account</h1>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
              <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="register.php" data-validate="true" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input
              type="text"
              id="name"
              name="name"
              data-label="Full name"
              class="form-control"
              value="<?= e($name) ?>"
              required
            >
          </div>

          <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input
              type="email"
              id="email"
              name="email"
              data-label="Email address"
              class="form-control"
              value="<?= e($email) ?>"
              required
            >
          </div>

          <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input
              type="password"
              id="password"
              name="password"
              data-label="Password"
              data-min-length="6"
              class="form-control"
              required
            >
          </div>

          <div class="mb-3">
            <label for="confirm_password" class="form-label">Confirm Password</label>
            <input
              type="password"
              id="confirm_password"
              name="confirm_password"
              data-label="Confirm password"
              data-match="#password"
              class="form-control"
              required
            >
          </div>

          <button type="submit" class="btn btn-primary w-100">Register</button>
        </form>

        <p class="mt-3 mb-0 text-center small">
          Already have an account? <a href="login.php">Log in</a>
        </p>
      </div>
    </div>
  </main>

  <script src="assets/js/validation.js"></script>
</body>
</html>