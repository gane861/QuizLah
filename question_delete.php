<?php
declare(strict_types=1);
require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: questions.php');
    exit;
}

$csrf = $_POST['csrf_token'] ?? null;
if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$questionId = (int) ($_POST['id'] ?? 0);
$stmt = mysqli_prepare($conn, 'DELETE FROM questions WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $questionId);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: questions.php?deleted=1');
exit;
