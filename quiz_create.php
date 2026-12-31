<?php
declare(strict_types=1);

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';

require_admin();

$user = current_user();
$title = '';
$subject = '';
$difficulty = 'easy';
$apiCategoryId = '';
$errors = [];

// Fetch Open Trivia DB categories (with graceful fallback if offline/blocked)
$apiCategories = [];
$apiError = '';
$context = stream_context_create([
    'http' => [
        'timeout' => 5,
        'header'  => "User-Agent: QuizLah-BCI2323/1.0\r\n",
    ],
]);
$rawApi = @file_get_contents('https://opentdb.com/api_category.php', false, $context);
if ($rawApi !== false) {
    $decoded = json_decode($rawApi, true);
    if (is_array($decoded) && !empty($decoded['trivia_categories']) && is_array($decoded['trivia_categories'])) {
        $apiCategories = $decoded['trivia_categories'];
    } else {
        $apiError = 'Could not parse Open Trivia DB categories.';
    }
} else {
    $apiError = 'Open Trivia DB categories unavailable right now; you can still save with no API category.';
}

$allowedDifficulties = ['easy', 'medium', 'hard'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string) ($_POST['title'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $difficulty = trim((string) ($_POST['difficulty'] ?? 'easy'));
    $apiCategoryRaw = trim((string) ($_POST['api_category_id'] ?? ''));
    $csrf = $_POST['csrf_token'] ?? null;

    if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
        $errors[] = 'Invalid form token. Please refresh and try again.';
    }

    if ($title === '' || mb_strlen($title) < 3) {
        $errors[] = 'Quiz title must be at least 3 characters.';
    }

    if ($subject === '') {
        $errors[] = 'Subject is required.';
    }

    if (!in_array($difficulty, $allowedDifficulties, true)) {
        $errors[] = 'Invalid difficulty selected.';
    }

    $apiCategoryParam = null;
    if ($apiCategoryRaw !== '') {
        if (!ctype_digit($apiCategoryRaw) || (int) $apiCategoryRaw <= 0) {
            $errors[] = 'API category ID must be a positive number.';
        } else {
            $apiCategoryParam = (int) $apiCategoryRaw;
            $apiCategoryId = $apiCategoryRaw;
        }
    }

    if (empty($errors)) {
        $createdBy = (int) $user['id'];
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO quizzes (title, subject, difficulty, api_category_id, created_by) VALUES (?, ?, ?, ?, ?)'
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssii', $title, $subject, $difficulty, $apiCategoryParam, $createdBy);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header('Location: quizzes.php?created=1');
                exit;
            }
            $errors[] = 'Failed to create quiz.';
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = 'Database error while creating quiz.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Quiz - QuizLah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
      <a class="navbar-brand" href="quizzes.php">QuizLah</a>
      <div class="d-flex align-items-center gap-3 text-white small">
        <span><?= e($user['name'] ?? '') ?> (admin)</span>
        <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
      </div>
    </div>
  </nav>

  <main class="container py-5 auth-container">
  <div class="card shadow-sm page-card">
    <div class="card-body p-4">
      <h1 class="h4 mb-3 ql-title">QuizLah</h1>

        <?php if ($apiError !== ''): ?>
          <div class="alert alert-warning small"><?= e($apiError) ?></div>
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

        <form method="post" action="quiz_create.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div class="mb-3">
            <label for="title" class="form-label">Quiz Title</label>
            <input type="text" id="title" name="title" class="form-control" value="<?= e($title) ?>" required>
          </div>

          <div class="mb-3">
            <label for="subject" class="form-label">Subject</label>
            <input type="text" id="subject" name="subject" class="form-control" placeholder="e.g., Networking, Web Dev" value="<?= e($subject) ?>" required>
          </div>

          <div class="mb-3">
            <label for="difficulty" class="form-label">Difficulty</label>
            <select id="difficulty" name="difficulty" class="form-select">
              <?php foreach ($allowedDifficulties as $diff): ?>
                <option value="<?= e($diff) ?>" <?= $difficulty === $diff ? 'selected' : '' ?>>
                  <?= e(ucfirst($diff)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-4">
            <label for="api_category_id" class="form-label">Open Trivia DB Category (Optional)</label>
            <select id="api_category_id" name="api_category_id" class="form-select">
              <option value="">None / Manual Quiz</option>
              <?php foreach ($apiCategories as $cat): ?>
                <?php $catId = (string) ($cat['id'] ?? ''); ?>
                <option value="<?= e($catId) ?>" <?= $apiCategoryId === $catId ? 'selected' : '' ?>>
                  <?= e((string) ($cat['name'] ?? '')) ?> (#<?= e($catId) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Save Quiz</button>
            <a href="quizzes.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</body>
</html>