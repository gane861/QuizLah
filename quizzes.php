<?php
declare(strict_types=1);

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();
$subjectFilter = trim((string) ($_GET['subject'] ?? ''));
$difficultyFilter = trim((string) ($_GET['difficulty'] ?? ''));

$allowedDifficulties = ['easy', 'medium', 'hard'];
if (!in_array($difficultyFilter, $allowedDifficulties, true)) {
    $difficultyFilter = '';
}

$flashSuccess = '';
$flashError = '';

if (isset($_GET['created']) && $_GET['created'] === '1') {
    $flashSuccess = 'Quiz created successfully.';
} elseif (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $flashSuccess = 'Quiz updated successfully.';
} elseif (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $flashSuccess = 'Quiz deleted successfully.';
}

// Fetch distinct subjects for the filter dropdown
$subjects = [];
$subResult = mysqli_query($conn, 'SELECT DISTINCT subject FROM quizzes ORDER BY subject ASC');
if ($subResult) {
    while ($row = mysqli_fetch_assoc($subResult)) {
        $subjects[] = (string) $row['subject'];
    }
    mysqli_free_result($subResult);
}

// Build filtered quiz query with prepared statement
$sql = 'SELECT q.id, q.title, q.subject, q.difficulty, q.api_category_id, q.created_at, u.name AS creator_name
        FROM quizzes q
        INNER JOIN users u ON q.created_by = u.id
        WHERE 1=1';
$types = '';
$params = [];

if ($subjectFilter !== '') {
    $sql .= ' AND q.subject = ?';
    $types .= 's';
    $params[] = $subjectFilter;
}

if ($difficultyFilter !== '') {
    $sql .= ' AND q.difficulty = ?';
    $types .= 's';
    $params[] = $difficultyFilter;
}

$sql .= ' ORDER BY q.created_at DESC';

$quizzes = [];
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $quizzes[] = $row;
        }
        mysqli_free_result($result);
    }
    mysqli_stmt_close($stmt);
} else {
    $flashError = 'Unable to load quizzes right now.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quizzes - QuizLah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
      <a class="navbar-brand" href="quizzes.php">QuizLah</a>
      <div class="d-flex align-items-center gap-3 text-white small">
        <span><?= e($user['name'] ?? '') ?> (<?= e($user['role'] ?? 'student') ?>)</span>
        <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
      </div>
    </div>
  </nav>

  <div class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h1 class="h3 mb-0">Quizzes</h1>
      <?php if (is_admin()): ?>
        <a href="questions.php" class="btn btn-outline-secondary">Questions</a> 
        <a href="quiz_create.php" class="btn btn-primary">+ Create Quiz</a>
      <?php endif; ?>
    </div>

    <?php if ($flashSuccess !== ''): ?>
      <div class="alert alert-success"><?= e($flashSuccess) ?></div>
    <?php endif; ?>

    <?php if ($flashError !== ''): ?>
      <div class="alert alert-danger"><?= e($flashError) ?></div>
    <?php endif; ?>

    <form method="get" action="quizzes.php" class="card card-body mb-4">
      <div class="row g-2 align-items-end">
        <div class="col-md-5">
          <label for="subject" class="form-label">Subject</label>
          <select id="subject" name="subject" class="form-select">
            <option value="">All Subjects</option>
            <?php foreach ($subjects as $subj): ?>
              <option value="<?= e($subj) ?>" <?= $subjectFilter === $subj ? 'selected' : '' ?>>
                <?= e($subj) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="difficulty" class="form-label">Difficulty</label>
          <select id="difficulty" name="difficulty" class="form-select">
            <option value="">All Difficulties</option>
            <?php foreach ($allowedDifficulties as $diff): ?>
              <option value="<?= e($diff) ?>" <?= $difficultyFilter === $diff ? 'selected' : '' ?>>
                <?= e(ucfirst($diff)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-secondary w-100">Filter</button>
          <a href="quizzes.php" class="btn btn-outline-secondary">Reset</a>
        </div>
      </div>
    </form>

    <?php if (empty($quizzes)): ?>
      <div class="alert alert-info">No quizzes match the current filter.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-bordered table-hover bg-white align-middle">
          <thead class="table-light">
            <tr>
              <th>Title</th>
              <th>Subject</th>
              <th>Difficulty</th>
              <th>API Cat</th>
              <th>Created By</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($quizzes as $quiz): ?>
              <tr>
                <td><?= e((string) $quiz['title']) ?></td>
                <td><?= e((string) $quiz['subject']) ?></td>
                <td><span class="badge text-bg-secondary"><?= e(ucfirst((string) $quiz['difficulty'])) ?></span></td>
                <td><?= $quiz['api_category_id'] !== null ? e((string) $quiz['api_category_id']) : '-' ?></td>
                <td><?= e((string) $quiz['creator_name']) ?></td>
                <td class="text-nowrap">
                  <a href="take_quiz.php?id=<?= (int) $quiz['id'] ?>" class="btn btn-sm btn-outline-primary">Take</a>
                  <?php if (is_admin()): ?>
                    <a href="quiz_edit.php?id=<?= (int) $quiz['id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
                    <form method="post" action="quiz_delete.php" class="d-inline" onsubmit="return confirm('Delete this quiz?');">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="id" value="<?= (int) $quiz['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                  <?php endif; ?>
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