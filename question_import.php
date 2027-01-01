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

$quizId = 0;
$amount = 5;
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quizId = (int) ($_POST['quiz_id'] ?? 0);
    $amount = (int) ($_POST['amount'] ?? 0);
    $csrf = $_POST['csrf_token'] ?? null;

    if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
        $errors[] = 'Invalid form token. Please refresh and try again.';
    }
    if (!isset($quizzes[$quizId])) {
        $errors[] = 'Please choose a quiz.';
    }
    if ($amount < 1 || $amount > 20) {
        $errors[] = 'Number of questions must be from 1 to 20.';
    }

    if (empty($errors)) {
        $catId = (int) $quizzes[$quizId]['api_category_id'];
        $query = http_build_query([
            'amount'     => $amount,
            'type'       => 'multiple',
            'difficulty' => $quizzes[$quizId]['difficulty'],
        ] + ($catId > 0 ? ['category' => $catId] : []));
        $context = stream_context_create([
            'http' => [
                'timeout' => 6,
                'header'  => "User-Agent: QuizLah-BCI2323/1.0\r\n",
            ],
        ]);
        $raw = @file_get_contents('https://opentdb.com/api.php?' . $query, false, $context);
        $api = $raw !== false ? json_decode($raw, true) : null;

        if (!is_array($api)) {
            $errors[] = 'Open Trivia DB is unavailable. Please wait a few seconds and try again.';
        } elseif ((int) ($api['response_code'] ?? -1) !== 0) {
            $errors[] = 'No questions received. Try a smaller number or try again later.';
        } else {
            $added = 0;
            $check = mysqli_prepare($conn, 'SELECT id FROM questions WHERE quiz_id = ? AND question_text = ?');
            $insert = mysqli_prepare(
                $conn,
                'INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($api['results'] as $item) {
                $text = html_entity_decode((string) $item['question'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $options = [];
                foreach (array_merge([$item['correct_answer']], $item['incorrect_answers']) as $option) {
                    $options[] = html_entity_decode((string) $option, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
                $correct = $options[0];
                shuffle($options);
                $letter = ['A', 'B', 'C', 'D'][array_search($correct, $options, true)];

                mysqli_stmt_bind_param($check, 'is', $quizId, $text);
                mysqli_stmt_execute($check);
                mysqli_stmt_store_result($check);
                if (mysqli_stmt_num_rows($check) > 0) {
                    continue;
                }
                mysqli_stmt_bind_param($insert, 'issssss', $quizId, $text, $options[0], $options[1], $options[2], $options[3], $letter);
                if (mysqli_stmt_execute($insert)) {
                    $added++;
                }
            }
            $success = $added . ' question(s) imported.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Import Questions - QuizLah</title>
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
        <h1 class="h4 mb-3 ql-title">Import Questions</h1>
        <?php if ($success !== ''): ?>
          <div class="alert alert-success"><?= e($success) ?></div>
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
        <form method="post" action="question_import.php">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <div class="mb-3">
            <label for="quiz_id" class="form-label">Quiz</label>
            <select id="quiz_id" name="quiz_id" data-label="Quiz" class="form-select" required>
              <option value="">Choose a quiz</option>
              <?php foreach ($quizzes as $id => $quiz): ?>
                <option value="<?= $id ?>" <?= $quizId === $id ? 'selected' : '' ?>><?= e((string) $quiz['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-4">
            <label for="amount" class="form-label">Number of Questions</label>
            <input type="number" id="amount" name="amount" class="form-control" min="1" max="20" value="<?= $amount ?>" required>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Import</button>
            <a href="questions.php" class="btn btn-outline-secondary">Back</a>
          </div>
        </form>
        <p class="small text-muted mt-3 mb-0">Source: <a href="https://opentdb.com">Open Trivia DB</a> (CC BY-SA 4.0)</p>
      </div>
    </div>
  </main>
</body>
</html>
