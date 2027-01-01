<?php
declare(strict_types=1);

// my_materials.php: the logged-in user's own notes and their status.

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/material_helpers.php';
require_login();

$my_id = current_user()['id'];
$stmt = mysqli_prepare($conn, 'SELECT id, title, topic, status FROM materials WHERE created_by = ? ORDER BY created_at DESC, id DESC');
mysqli_stmt_bind_param($stmt, 'i', $my_id);
mysqli_stmt_execute($stmt);
$notes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$page_title = 'My notes';
include __DIR__ . '/includes/header.php';
?>

<div class="container page">
    <?php show_message(); ?>

    <div class="page-top">
        <div>
            <h1 class="h3 ql-title">My notes</h1>
            <p>Editing a note sends it back to the admin for review.</p>
        </div>
        <div class="page-buttons">
            <a class="btn btn-outline-primary" href="materials.php">All study materials</a>
            <a class="btn btn-primary" href="material_form.php">Add a note</a>
        </div>
    </div>

    <?php if (!$notes): ?>
        <p class="empty">You have not added any notes yet. Press Add a note to share your first one.</p>
    <?php endif; ?>

    <?php foreach ($notes as $note): ?>
        <article class="note note-row">
            <div>
                <h2><?= e($note['title']) ?></h2>
                <p class="note-info"><?= e($note['topic']) ?></p>
            </div>
            <span class="badge badge-<?= e($note['status']) ?>"><?= e(ucfirst($note['status'])) ?></span>
            <div class="note-buttons">
                <a class="btn btn-outline-primary" href="material_form.php?id=<?= (int) $note['id'] ?>"
                   aria-label="Edit <?= e($note['title']) ?>">Edit</a>
                <form method="post" action="material_action.php" data-confirm="Delete &quot;<?= e($note['title']) ?>&quot;? This cannot be undone.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $note['id'] ?>">
                    <button class="btn btn-outline-danger" type="submit" name="action" value="delete"
                            aria-label="Delete <?= e($note['title']) ?>">Delete</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<script src="assets/js/materials.js" defer></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
