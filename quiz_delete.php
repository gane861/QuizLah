<?php
declare(strict_types=1);

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: quizzes.php');
    exit;
}

$csrf = $_POST['csrf_token'] ?? null;
if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$quizId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$quizId || $quizId <= 0) {
    header('Location: quizzes.php');
    exit;
}

$stmt = mysqli_prepare($conn, 'DELETE FROM quizzes WHERE id = ?');
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $quizId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

header('Location: quizzes.php?deleted=1');
exit;