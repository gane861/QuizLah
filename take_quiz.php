<?php
declare(strict_types=1);

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();
$quizId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quizId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$quizId || $quizId <= 0) {
    header('Location: quizzes.php');
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    'SELECT q.id, q.title, q.subject, q.difficulty, q.api_category_id, u.name AS creator_name
     FROM quizzes q
     INNER JOIN users u ON q.created_by = u.id
     WHERE q.id = ? LIMIT 1'
);
$quiz = null;
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $quizId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $quiz = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
}

if (!$quiz) {
    header('Location: quizzes.php');
    exit;
}

$sessionKey = 'quizlah_attempt_' . (int) $quiz['id'];
$questions = $_SESSION[$sessionKey] ?? null;
$apiNotice = '';

if (!is_array($questions) || empty($questions) || $_SERVER['REQUEST_METHOD'] === 'GET') {
  //mira's part | Questions added by admin
      $qStmt = mysqli_prepare($conn, 'SELECT question_text, option_a, option_b, option_c, option_d, correct_option FROM questions WHERE quiz_id = ? ORDER BY id');
    mysqli_stmt_bind_param($qStmt, 'i', $quizId);
    mysqli_stmt_execute($qStmt);
    $qResult = mysqli_stmt_get_result($qStmt);
    while ($row = mysqli_fetch_assoc($qResult)) {
        $options = [(string) $row['option_a'], (string) $row['option_b'], (string) $row['option_c'], (string) $row['option_d']];
        $questions[] = [
            'index'    => count($questions),
            'question' => (string) $row['question_text'],
            'options'  => $options,
            'answer'   => $options[array_search($row['correct_option'], ['A', 'B', 'C', 'D'], true)],
        ];
    }
    mysqli_stmt_close($qStmt);
  //mira's part ended
    $questions = [];
    $catId = $quiz['api_category_id'] !== null ? (int) $quiz['api_category_id'] : 0;
    $diff = in_array((string) $quiz['difficulty'], ['easy', 'medium', 'hard'], true)
        ? (string) $quiz['difficulty']
        : 'easy';

    $query = http_build_query([
        'amount'     => 5,
        'type'       => 'multiple',
        'difficulty' => $diff,
    ] + ($catId > 0 ? ['category' => $catId] : []));

    $ctx = stream_context_create([
        'http' => [
            'timeout' => 6,
            'header'  => "User-Agent: QuizLah-BCI2323/1.0\r\n",
        ],
    ]);
$raw = $catId > 0 ? @file_get_contents('https://opentdb.com/api.php?' . $query, false, $ctx) : false;

    if (empty($questions) && $raw !== false) {
        $data = json_decode($raw, true);
        if (is_array($data) && (int) ($data['response_code'] ?? -1) === 0 && !empty($data['results'])) {
            foreach ($data['results'] as $idx => $item) {
                $correct = html_entity_decode((string) ($item['correct_answer'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $options = [$correct];
                foreach ((array) ($item['incorrect_answers'] ?? []) as $inc) {
                    $options[] = html_entity_decode((string) $inc, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
                shuffle($options);

                $questions[] = [
                    'index'    => $idx,
                    'question' => html_entity_decode((string) ($item['question'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'options'  => $options,
                    'answer'   => $correct,
                ];
            }
        }
    }

if (empty($questions) && $catId > 0) {
        $apiNotice = 'Live Open Trivia DB questions were unavailable; showing a local fallback question.';
        $questions = [
            [
                'index'    => 0,
                'question' => 'Which HTTP status code indicates a resource was not found?',
                'options'  => ['200', '301', '404', '500'],
                'answer'   => '404',
            ],
        ];
    }

    $_SESSION[$sessionKey] = $questions;
}

$submitted = false;
$score = 0;
$total = count($questions);
$saveError = '';
$answers = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? null;
    if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
        $saveError = 'Invalid form token. Please refresh and try again.';
    } else {
        $submitted = true;
        $answers = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];

        foreach ($questions as $q) {
            $i = (int) $q['index'];
            $chosen = (string) ($answers[$i] ?? '');
            if ($chosen !== '' && $chosen === (string) $q['answer']) {
                $score++;
            }
        }

        $userId = (int) $user['id'];
        $ins = mysqli_prepare(
            $conn,
            'INSERT INTO quiz_attempts (user_id, quiz_id, score, total_questions) VALUES (?, ?, ?, ?)'
        );
        if ($ins) {
            mysqli_stmt_bind_param($ins, 'iiii', $userId, $quizId, $score, $total);
            if (!mysqli_stmt_execute($ins)) {
                $saveError = 'Score graded, but saving to quiz_attempts failed.';
            }
            mysqli_stmt_close($ins);
        } else {
            $saveError = 'Score graded, but database statement could not be prepared.';
        }

        unset($_SESSION[$sessionKey]);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e((string) $quiz['title']) ?> - Take Quiz</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
      <a class="navbar-brand" href="quizzes.php">QuizLah</a>
      <div class="d-flex align-items-center gap-3 text-white small">
        <span><?= e((string) ($user['name'] ?? '')) ?> (<?= e((string) ($user['role'] ?? 'student')) ?>)</span>
        <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
      </div>
    </div>
  </nav>

  <div class="container pb-5" style="max-width: 760px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h1 class="h4 mb-0"><?= e((string) $quiz['title']) ?></h1>
        <div class="text-muted small">
          Subject: <?= e((string) $quiz['subject']) ?> &middot;
          Difficulty: <?= e(ucfirst((string) $quiz['difficulty'])) ?> &middot;
          By: <?= e((string) $quiz['creator_name']) ?>
        </div>
      </div>
      <a href="quizzes.php" class="btn btn-outline-secondary btn-sm">Back to Quizzes</a>
    </div>

    <?php if ($apiNotice !== ''): ?>
      <div class="alert alert-warning small"><?= e($apiNotice) ?></div>
    <?php endif; ?>

    <?php if ($saveError !== ''): ?>
      <div class="alert alert-danger"><?= e($saveError) ?></div>
    <?php endif; ?>

    <?php if ($submitted && $saveError === ''): ?>
      <div class="alert alert-success">
        <strong>Attempt Saved!</strong> You scored <strong><?= (int) $score ?> / <?= (int) $total ?></strong>.
      </div>
      <div class="d-flex gap-2">
        <a href="take_quiz.php?id=<?= (int) $quiz['id'] ?>" class="btn btn-primary">Retake Quiz</a>
        <a href="quizzes.php" class="btn btn-outline-secondary">Back to Quizzes</a>
      </div>

      <?php elseif (empty($questions)): ?>
  <div class="alert alert-info">
    No questions available yet. Please create a question first.
    <?php if (is_admin()): ?>
      <a href="question_create.php" class="alert-link"> Create Question</a>
    <?php endif; ?>
  </div>
    <?php else: ?>
      <form method="post" action="take_quiz.php?id=<?= (int) $quiz['id'] ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int) $quiz['id'] ?>">

        <?php foreach ($questions as $q): ?>
          <?php $i = (int) $q['index']; ?>
          <div class="card shadow-sm mb-3">
            <div class="card-body">
              <h2 class="h6 mb-3">Q<?= $i + 1 ?>. <?= e((string) $q['question']) ?></h2>
              <?php foreach ($q['options'] as $optIdx => $opt): ?>
                <?php $inputId = 'q' . $i . '_opt' . $optIdx; ?>
                <div class="form-check mb-2">
                  <input
                    class="form-check-input"
                    type="radio"
                    name="answers[<?= $i ?>]"
                    id="<?= e($inputId) ?>"
                    value="<?= e((string) $opt) ?>"
                    <?= (isset($answers[$i]) && $answers[$i] === $opt) ? 'checked' : '' ?>
                    required
                  >
                  <label class="form-check-label" for="<?= e($inputId) ?>">
                    <?= e((string) $opt) ?>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>

        <button type="submit" class="btn btn-primary">Submit Attempt</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>