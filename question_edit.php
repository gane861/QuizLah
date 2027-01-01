<?php
declare(strict_types=1);
require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';
require_admin();
$user = current_user();

$quizzes = [];
$result = mysqli_query($conn, 'SELECT id, title, difficulty, api_category_id FROM quizzes ORDER BY title ASC');
while ($row = mysqli_fetch_assoc($result)) {
    $quizzes[(int) $row['id']] = $row;
}

$questionId = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, 'SELECT * FROM questions WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $questionId);
mysqli_stmt_execute($stmt);
$question = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$question) {
    header('Location: questions.php');
    exit;
}

$quizId = (int) $question['quiz_id'];
$data = [];
foreach (['question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option'] as $field) {
    $data[$field] = (string) $question[$field];
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quizId = (int) ($_POST['quiz_id'] ?? 0);
    foreach (array_keys($data) as $field) {
        $data[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $csrf = $_POST['csrf_token'] ?? null;

    if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
        $errors[] = 'Invalid form token. Please refresh and try again.';
    }
    if (!isset($quizzes[$quizId])) {
        $errors[] = 'Please choose a quiz.';
    }
    if ($data['question_text'] === '' || mb_strlen($data['question_text']) > 500) {
        $errors[] = 'Question must be 1 to 500 characters.';
    }
    $options = [$data['option_a'], $data['option_b'], $data['option_c'], $data['option_d']];
    foreach ($options as $option) {
        if ($option === '' || mb_strlen($option) > 255) {
            $errors[] = 'Each option must be 1 to 255 characters.';
            break;
        }
    }
    if (count(array_unique(array_map('mb_strtolower', $options))) < 4) {
        $errors[] = 'The four options must be different.';
    }
    if (!in_array($data['correct_option'], ['A', 'B', 'C', 'D'], true)) {
        $errors[] = 'Please choose the correct answer.';
    }

    if (empty($errors)) {
        $check = mysqli_prepare($conn, 'SELECT id FROM questions WHERE quiz_id = ? AND question_text = ? AND id <> ?');
        mysqli_stmt_bind_param($check, 'isi', $quizId, $data['question_text'], $questionId);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        if (mysqli_stmt_num_rows($check) > 0) {
            $errors[] = 'This question already exists in the quiz.';
        }
        mysqli_stmt_close($check);
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare(
            $conn,
            'UPDATE questions SET quiz_id = ?, question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_option = ? WHERE id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'issssssi', $quizId, $data['question_text'], $data['option_a'], $data['option_b'], $data['option_c'], $data['option_d'], $data['correct_option'], $questionId);
        if (mysqli_stmt_execute($stmt)) {
            header('Location: questions.php?updated=1');
            exit;
        }
        $errors[] = 'Failed to update question.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Question - QuizLah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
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
        <h1 class="h4 mb-3 ql-title">Edit Question</h1>
        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
        <form method="post" action="question_edit.php" data-validate="true" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= $questionId ?>">
          <div class="mb-3">
            <label for="quiz_id" class="form-label">Quiz</label>
            <select id="quiz_id" name="quiz_id" data-label="Quiz" class="form-select" required>
              <option value="">Choose a quiz</option>
              <?php foreach ($quizzes as $id => $quiz): ?>
                <option value="<?= $id ?>" <?= $quizId === $id ? 'selected' : '' ?>><?= e((string) $quiz['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label for="question_text" class="form-label">Question</label>
            <textarea id="question_text" name="question_text" data-label="Question" class="form-control" maxlength="500" required><?= e($data['question_text']) ?></textarea>
          </div>
          <div class="mb-3">
            <label for="option_a" class="form-label">Option A</label>
            <input type="text" id="option_a" name="option_a" data-label="Option A" class="form-control" maxlength="255" value="<?= e($data['option_a']) ?>" required>
          </div>
          <div class="mb-3">
            <label for="option_b" class="form-label">Option B</label>
            <input type="text" id="option_b" name="option_b" data-label="Option B" class="form-control" maxlength="255" value="<?= e($data['option_b']) ?>" required>
          </div>
          <div class="mb-3">
            <label for="option_c" class="form-label">Option C</label>
            <input type="text" id="option_c" name="option_c" data-label="Option C" class="form-control" maxlength="255" value="<?= e($data['option_c']) ?>" required>
          </div>
          <div class="mb-3">
            <label for="option_d" class="form-label">Option D</label>
            <input type="text" id="option_d" name="option_d" data-label="Option D" class="form-control" maxlength="255" value="<?= e($data['option_d']) ?>" required>
          </div>
          <div class="mb-4">
            <label for="correct_option" class="form-label">Correct Answer</label>
            <select id="correct_option" name="correct_option" data-label="Correct answer" class="form-select" required>
              <option value="">Choose</option>
              <?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
                <option value="<?= $letter ?>" <?= $data['correct_option'] === $letter ? 'selected' : '' ?>><?= $letter ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Update Question</button>
            <a href="questions.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </main>
  <script src="assets/js/validation.js"></script>
</body>
</html>