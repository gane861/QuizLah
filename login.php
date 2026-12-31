<?php
declare(strict_types=1);

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: quizzes.php');
    exit;
}

$email = '';
$errors = [];
$registeredNotice = isset($_GET['registered']) && $_GET['registered'] === '1';
$loggedOutNotice = isset($_GET['logged_out']) && $_GET['logged_out'] === '1';

$redirectTarget = 'quizzes.php';
$rawRedirect = (string) ($_GET['redirect'] ?? $_POST['redirect'] ?? '');
if ($rawRedirect !== '' && str_starts_with($rawRedirect, '/') && !str_starts_with($rawRedirect, '//')) {
    $redirectTarget = $rawRedirect;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $csrf = $_POST['csrf_token'] ?? null;

    if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
        $errors[] = 'Invalid form token. Please refresh and try again.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1'
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, (string) $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = (string) $user['name'];
                $_SESSION['user_email'] = (string) $user['email'];
                $_SESSION['user_role'] = (string) $user['role'];

                header('Location: ' . $redirectTarget);
                exit;
            }

            $errors[] = 'Invalid email or password.';
        } else {
            $errors[] = 'Unable to process login right now.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - QuizLah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
  <main class="container py-5 auth-container">
  <div class="card shadow-sm page-card">
    <div class="card-body p-4">
      <h1 class="h4 mb-3 ql-title">QuizLah Login</h1>

        <?php if ($registeredNotice): ?>
          <div class="alert alert-success">Registration successful. Please log in.</div>
        <?php endif; ?>

        <?php if ($loggedOutNotice): ?>
          <div class="alert alert-info">You have been logged out.</div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="login.php" data-validate="true" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">

          <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input
              type="email"
              id="email"
              name="email"
              data-label="Email address"
              class="form-control"
              value="<?= e($email) ?>"
              autocomplete="email"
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
              class="form-control"
              autocomplete="current-password"
              required
            >
          </div>

          <button type="submit" class="btn btn-primary w-100">Log In</button>
        </form>

        <div class="mt-3 text-center small">
          <a href="register.php">Register</a>
        </div>
      </div>
    </div>
  </div>

  <script src="assets/js/validation.js"></script>
</body>
</html>