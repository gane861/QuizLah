<?php
declare(strict_types=1);
require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';
require_admin();
$user = current_user();
$keyword = trim((string) ($_GET['keyword'] ?? ''));
$quizId = (int) ($_GET['quiz_id'] ?? 0);

$flashSuccess = '';
if (isset($_GET['created'])) {
    $flashSuccess = 'Question created successfully.';
} elseif (isset($_GET['updated'])) {
    $flashSuccess = 'Question updated successfully.';
} elseif (isset($_GET['deleted'])) {
    $flashSuccess = 'Question deleted successfully.';
}

$quizzes = [];
$result = mysqli_query($conn, 'SELECT id, title, difficulty, api_category_id FROM quizzes ORDER BY title ASC');
while ($row = mysqli_fetch_assoc($result)) {
    $quizzes[(int) $row['id']] = $row;
}

$sql = 'SELECT q.id, q.question_text, q.correct_option, z.title
        FROM questions q
        INNER JOIN quizzes z ON q.quiz_id = z.id
        WHERE q.question_text LIKE ?';
$types = 's';
$params = ['%' . addcslashes($keyword, '%_\\') . '%'];

if ($quizId > 0) {
    $sql .= ' AND q.quiz_id = ?';
    $types .= 'i';
    $params[] = $quizId;
}
$sql .= ' ORDER BY q.id DESC';

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$questions = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Questions - QuizLah</title>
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
  <div class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h1 class="h3 mb-0">Questions</h1>
      <div class="d-flex gap-2">
        <a href="question_import.php" class="btn btn-outline-secondary">Import from API</a>
        <a href="question_create.php" class="btn btn-primary">+ Create Question</a>
      </div>
    </div>
    <?php if ($flashSuccess !== ''): ?>
      <div class="alert alert-success"><?= e($flashSuccess) ?></div>
    <?php endif; ?>
    <form method="get" action="questions.php" class="card card-body mb-4">
      <div class="row g-2 align-items-end">
        <div class="col-md-5">
          <label for="keyword" class="form-label">Keyword</label>
          <input type="text" id="keyword" name="keyword" class="form-control" value="<?= e($keyword) ?>">
        </div>
        <div class="col-md-4">
          <label for="quiz_id" class="form-label">Quiz</label>
            <select id="quiz_id" name="quiz_id" data-label="Quiz" class="form-select" >
              <option value="">All Quizzes</option>
              <?php foreach ($quizzes as $id => $quiz): ?>
                <option value="<?= $id ?>" <?= $quizId === $id ? 'selected' : '' ?>><?= e((string) $quiz['title']) ?></option>
              <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-secondary w-100">Filter</button>
          <a href="questions.php" class="btn btn-outline-secondary">Reset</a>
        </div>
      </div>
    </form>
    <?php if (empty($questions)): ?>
      <div class="alert alert-info">No questions match the current filter.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-bordered table-hover bg-white align-middle">
          <thead class="table-light">
            <tr>
              <th>Question</th>
              <th>Quiz</th>
              <th>Answer</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($questions as $q): ?>
              <tr>
                <td><?= e((string) $q['question_text']) ?></td>
                <td><?= e((string) $q['title']) ?></td>
                <td><?= e((string) $q['correct_option']) ?></td>
                <td class="text-nowrap">
                  <a href="question_edit.php?id=<?= (int) $q['id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
                  <form method="post" action="question_delete.php" class="d-inline" onsubmit="return confirm('Delete this question?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
