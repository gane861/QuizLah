<?php
declare(strict_types=1);

// materials.php: approved notes, search by title, filter by topic,
// and the word meaning lookup (Free Dictionary API, see assets/js/materials.js).

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/material_helpers.php';

// 1. Read the search form. It uses GET, so the search stays in the URL.
$search = input($_GET, 'search');
$topic  = input($_GET, 'topic');

// 2. Topics for the dropdown. Only topics that have an approved note.
$result = mysqli_query($conn, "SELECT DISTINCT topic FROM materials WHERE status = 'approved' ORDER BY topic");
$topics = array_column(mysqli_fetch_all($result, MYSQLI_ASSOC), 'topic');

// 3. Get the notes. The ? marks are filled in by bind_param (prepared
//    statement), so text typed by the user can never change the SQL.
//    addcslashes makes % and _ count as normal characters in LIKE.
$title_like = '%' . addcslashes($search, '%_\\') . '%';

$stmt = mysqli_prepare($conn,
    "SELECT id, title, topic, notes, resource_url, created_at
     FROM materials
     WHERE status = 'approved'
       AND title LIKE ?
       AND (? = '' OR topic = ?)
     ORDER BY created_at DESC, id DESC");
mysqli_stmt_bind_param($stmt, 'sss', $title_like, $topic, $topic);
mysqli_stmt_execute($stmt);
$notes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$is_filtered = $search !== '' || $topic !== '';

$page_title = 'Study materials';
include __DIR__ . '/includes/header.php';
?>

<div class="container page">
    <?php show_message(); ?>

    <div class="page-top">
        <div>
            <h1 class="h3 ql-title">Study materials</h1>
            <p>Short notes and links shared by students and checked by an admin.</p>
        </div>
        <div class="page-buttons">
            <?php if (is_admin()): ?>
                <a class="btn btn-outline-primary" href="material_review.php">Review notes</a>
            <?php elseif (is_logged_in()): ?>
                <a class="btn btn-outline-primary" href="my_materials.php">My notes</a>
            <?php endif; ?>
            <a class="btn btn-primary" href="material_form.php">Add a note</a>
        </div>
    </div>

    <div class="row gy-5">
        <div class="col-lg-8">
            <form class="search-bar" method="get" action="materials.php">
                <div class="search-title">
                    <label class="form-label" for="search">Search by title</label>
                    <input class="form-control" type="search" id="search" name="search" maxlength="150" value="<?= e($search) ?>">
                </div>
                <div>
                    <label class="form-label" for="topic">Topic</label>
                    <select class="form-select" id="topic" name="topic">
                        <option value="">All topics</option>
                        <?php foreach ($topics as $name): ?>
                            <option value="<?= e($name) ?>" <?= $name === $topic ? 'selected' : '' ?>><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Search</button>
            </form>
            <p class="d-lg-none"><a href="#dictionary">Look up a word</a></p>

            <?php if ($is_filtered): ?>
                <p>
                    <?= count($notes) ?> <?= count($notes) === 1 ? 'note' : 'notes' ?> found.
                    <a href="materials.php">Clear search</a>
                </p>
            <?php endif; ?>

            <?php if (!$notes && $is_filtered): ?>
                <p class="empty">No note matches this search. Try a shorter title or choose All topics.</p>
            <?php elseif (!$notes): ?>
                <p class="empty">No approved notes yet. Add the first one, and it appears here after an admin approves it.</p>
            <?php endif; ?>

            <?php foreach ($notes as $note): ?>
                <article class="note">
                    <h2><?= e($note['title']) ?></h2>
                    <p class="note-info"><?= e($note['topic']) ?>, added <?= date('j M Y', strtotime($note['created_at'])) ?></p>
                    <details>
                        <summary>Read note</summary>
                        <!-- nl2br keeps the line breaks the student typed -->
                        <p class="note-text"><?= nl2br(e($note['notes'])) ?></p>
                    </details>
                    <?php if ($note['resource_url']): ?>
                        <a href="<?= e((string) $note['resource_url']) ?>" target="_blank" rel="noopener noreferrer">Open link (new tab)</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>

        <aside class="col-lg-4">
            <section class="panel" id="dictionary">
                <h2>Look up a word</h2>
                <p>Type one English word from your notes to see its meaning.</p>
                <form id="word-form">
                    <label class="form-label" for="word">English word</label>
                    <div class="word-row">
                        <input class="form-control" type="text" id="word" maxlength="50" autocomplete="off" autocapitalize="none">
                        <button class="btn btn-primary" type="submit">Look up</button>
                    </div>
                </form>
                <!-- assets/js/materials.js puts the answer or an error message here -->
                <div id="word-result" aria-live="polite"></div>
            </section>
        </aside>
    </div>
</div>

<script src="assets/js/materials.js" defer></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
