<?php
declare(strict_types=1);

// material_action.php: does the Delete, Approve and Reject buttons.
// It shows no page. It changes the database, then goes back to the list.

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/material_helpers.php';
require_login();

$list_page = is_admin() ? 'material_review.php' : 'my_materials.php';

// Only accept a form sent by our own pages (POST + correct token).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf(input($_POST, 'csrf_token'))) {
    set_message('danger', 'Nothing was changed. Please use the buttons in the list.');
    go_to($list_page);
}

$action = input($_POST, 'action');
$id     = (int) input($_POST, 'id');
$my_id  = current_user()['id'];

try {
    if ($action === 'delete') {
        if (is_admin()) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM materials WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
        } else {
            // created_by makes sure students can only delete their own notes.
            $stmt = mysqli_prepare($conn, 'DELETE FROM materials WHERE id = ? AND created_by = ?');
            mysqli_stmt_bind_param($stmt, 'ii', $id, $my_id);
        }
        $done_text = 'Note deleted.';
    } elseif ($action === 'approve' || $action === 'reject') {
        require_admin();
        $status = $action === 'approve' ? 'approved' : 'rejected';
        $stmt = mysqli_prepare($conn, 'UPDATE materials SET status = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $status, $id);
        $done_text = $action === 'approve' ? 'Note approved. Students can see it now.' : 'Note rejected.';
    } else {
        set_message('danger', 'Unknown action. Nothing was changed.');
        go_to($list_page);
    }

    mysqli_stmt_execute($stmt);

    // affected_rows = how many rows changed. 0 means no matching note.
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        set_message('success', $done_text);
    } else {
        set_message('danger', 'Nothing was changed. The note may already be deleted or updated.');
    }
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
    set_message('danger', 'The change could not be saved. Please try again.');
}

go_to($list_page);
