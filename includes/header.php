<?php
// header.php: the top part of a page (Bootstrap, CSS and the shared navbar).
//
// How to use it:
//   require_once __DIR__ . '/quizdb.php';
//   require_once __DIR__ . '/includes/auth.php';
//   $page_title = 'Study materials';
//   include __DIR__ . '/includes/header.php';
//   ... page content ...
//   include __DIR__ . '/includes/footer.php';

require_once __DIR__ . '/auth.php';

// 1. Menu list: file name => text shown in the navbar.
$menu = [
    'index.php'     => 'Home',
    'quizzes.php'   => 'Quizzes',
    'materials.php' => 'Study materials',
    'targets.php'   => 'My targets',
];

// 2. Check whether the page file exists yet.
//    If not, the navbar shows "Coming soon", so there are no broken links.
function page_ready(string $file): bool
{
    return file_exists(dirname(__DIR__) . '/' . $file);
}

$page_title   = $page_title ?? 'QuizLah';
$current_page = basename($_SERVER['SCRIPT_NAME']);   // e.g. "materials.php"
$member       = current_user();                      // null when not logged in
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title) ?> - QuizLah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- style.css is the group's main look. pages.css adds the homepage and notes pages. -->
  <link href="assets/css/style.css" rel="stylesheet">
  <link href="assets/css/pages.css" rel="stylesheet">
</head>
<body class="ql-page">
  <a class="skip-link" href="#content">Skip to content</a>

  <nav class="navbar navbar-expand-lg navbar-dark ql-navbar" aria-label="Main menu">
    <div class="container">
      <a class="navbar-brand" href="index.php">QuizLah</a>

      <!-- This button only appears on small screens -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
              data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Open menu">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav me-auto">
          <?php foreach ($menu as $file => $label): ?>
            <li class="nav-item">
              <?php if (!page_ready($file)): ?>
                <span class="nav-link nav-soon"><?= e($label) ?> <small>(coming soon)</small></span>
              <?php elseif ($file === $current_page): ?>
                <a class="nav-link active" aria-current="page" href="<?= e($file) ?>"><?= e($label) ?></a>
              <?php else: ?>
                <a class="nav-link" href="<?= e($file) ?>"><?= e($label) ?></a>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>

        <div class="nav-user">
          <?php if ($member): ?>
            <span><?= e($member['name']) ?> (<?= e($member['role']) ?>)</span>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
          <?php else: ?>
            <a class="nav-link" href="login.php">Log in</a>
            <a class="btn btn-outline-light btn-sm" href="register.php">Register</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>

  <main id="content">
