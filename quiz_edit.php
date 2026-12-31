<?php
declare(strict_types=1);

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';

require_admin();

$user = current_user();
$quizId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quizId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$quizId || $quizId <= 0) {
    header('Location: quizzes.php');
    exit;
}

$allowedDifficulties = ['easy', 'medium', 'hard'];
$errors = [];

$fetchStmt = mysqli_prepare(
    $conn,
    'SELECT id, title, subject, difficulty, api_category_id FROM quizzes WHERE id = ? LIMIT 1'
);
$quiz = null;
if ($fetchStmt) {
    mysqli_stmt_bind_param($fetchStmt, 'i', $quizId);
    mysqli_stmt_execute($fetchStmt);
    $res = mysqli_stmt_get_result($fetchStmt);
    $quiz = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($fetchStmt);
}

if (!$quiz) {
    header('Location: quizzes.php');
    exit;
}

$title = (string) $quiz['title'];
$subject = (string) $quiz['subject'];
$difficulty = (string) $quiz['difficulty'];
$apiCategoryId = $quiz['api_category_id'] !== null ? (string) $quiz['api_category_id'] : '';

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
        $updStmt = mysqli_prepare(
            $conn,
            'UPDATE quizzes SET title = ?, subject = ?, difficulty = ?, api_category_id = ? WHERE id = ?'
        );
        if ($updStmt) {
            mysqli_stmt_bind_param($updStmt, 'sssii', $title, $subject, $difficulty, $apiCategoryParam, $quizId);
            if (mysqli_stmt_execute($updStmt)) {
                mysqli_stmt_close($updStmt);
                header('Location: quizzes.php?updated=1');
                exit;
            }
            $errors[] = 'Failed to update quiz.';
            mysqli_stmt_close($updStmt);
        } else {
            $errors[] = 'Database error while updating quiz.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Quiz - QuizLah</title>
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
      <h1 class="h4 mb-3 ql-title">QuizLah Login</h1>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="quiz_edit.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= (int) $quizId ?>">

          <div class="mb-3">
            <label for="title" class="form-label">Quiz Title</label>
            <input type="text" id="title" name="title" class="form-control" value="<?= e($title) ?>" required>
          </div>

          <div class="mb-3">
            <label for="subject" class="form-label">Subject</label>
            <input type="text" id="subject" name="subject" class="form-control" value="<?= e($subject) ?>" required>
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
            <label for="api_category_id" class="form-label">Open Trivia DB Category ID (Optional)</label>
            <input type="number" min="1" id="api_category_id" name="api_category_id" class="form-control" value="<?= e($apiCategoryId) ?>">
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Update Quiz</button>
            <a href="quizzes.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</body>
</html>