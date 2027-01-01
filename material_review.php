<?php
declare(strict_types=1);

// material_review.php: admin reviews and manages every note.

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/material_helpers.php';
require_admin();   // stops students from opening this page

// 1. Which status to show. Anything not in this list becomes "pending".
$statuses = ['pending', 'approved', 'rejected'];
$status   = input($_GET, 'status');
if (!in_array($status, $statuses, true)) {
    $status = 'pending';
}

// 2. Count the notes in each status for the menu.
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
$result = mysqli_query($conn, 'SELECT status, COUNT(*) AS total FROM materials GROUP BY status');
while ($row = mysqli_fetch_assoc($result)) {
    $counts[$row['status']] = $row['total'];
}

// 3. Get the notes together with the name of the student (JOIN users).
//    Oldest first, so the note that waited longest is reviewed first.
$stmt = mysqli_prepare($conn,
    'SELECT m.id, m.title, m.topic, m.notes, m.resource_url, m.created_at, u.name
     FROM materials m
     JOIN users u ON u.id = m.created_by
     WHERE m.status = ?
     ORDER BY m.created_at, m.id');
mysqli_stmt_bind_param($stmt, 's', $status);
mysqli_stmt_execute($stmt);
$notes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$page_title = 'Review notes';
include __DIR__ . '/includes/header.php';
?>

<div class="container page">
    <?php show_message(); ?>

    <div class="page-top">
        <div>
            <h1 class="h3 ql-title">Review notes</h1>
            <p>Students can only see notes that you approve.</p>
        </div>
        <div class="page-buttons">
            <a class="btn btn-outline-primary" href="materials.php">All study materials</a>
            <a class="btn btn-primary" href="material_form.php">Add a note</a>
        </div>
    </div>

    <nav class="nav nav-tabs status-tabs" aria-label="Note status">
        <?php foreach ($statuses as $name): ?>
            <a class="nav-link <?= $name === $status ? 'active' : '' ?>" <?= $name === $status ? 'aria-current="page"' : '' ?>
               href="material_review.php?status=<?= $name ?>"><?= ucfirst($name) ?> (<?= $counts[$name] ?>)</a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$notes && $status === 'pending'): ?>
        <p class="empty">Nothing to review. New notes from students appear here.</p>
    <?php elseif (!$notes): ?>
        <p class="empty">No <?= $status ?> notes. Open Pending to review new ones.</p>
    <?php endif; ?>

    <?php foreach ($notes as $note): ?>
        <article class="note">
            <h2><?= e($note['title']) ?></h2>
            <p class="note-info"><?= e($note['topic']) ?>, by <?= e($note['name']) ?>, <?= date('j M Y', strtotime($note['created_at'])) ?></p>
            <p class="note-text"><?= nl2br(e($note['notes'])) ?></p>
            <?php if ($note['resource_url']): ?>
                <p><a href="<?= e((string) $note['resource_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $note['resource_url']) ?></a></p>
            <?php endif; ?>

            <div class="note-buttons">
                <form method="post" action="material_action.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $note['id'] ?>">
                    <?php if ($status !== 'approved'): ?>
                        <button class="btn btn-primary" type="submit" name="action" value="approve"
                                aria-label="Approve <?= e($note['title']) ?>">Approve</button>
                    <?php endif; ?>
                    <?php if ($status !== 'rejected'): ?>
                        <button class="btn btn-outline-primary" type="submit" name="action" value="reject"
                                aria-label="Reject <?= e($note['title']) ?>">Reject</button>
                    <?php endif; ?>
                </form>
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
