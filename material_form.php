<?php
declare(strict_types=1);

// material_form.php: one form for both jobs.
//   material_form.php        adds a new note
//   material_form.php?id=5   edits note number 5

require_once __DIR__ . '/quizdb.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/material_helpers.php';
require_login();

$my_id = current_user()['id'];
$id    = (int) input($_GET, 'id');     // 0 means a new note
$list_page = is_admin() ? 'material_review.php' : 'my_materials.php';

$note   = ['title' => '', 'topic' => '', 'notes' => '', 'resource_url' => ''];
$errors = [];

// 1. Editing: load the note and check that this user may change it.
if ($id > 0) {
    $stmt = mysqli_prepare($conn, 'SELECT title, topic, notes, resource_url, status, created_by FROM materials WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $saved = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    // Students can only edit their own notes. Admins can edit every note.
    if (!$saved || (!is_admin() && (int) $saved['created_by'] !== $my_id)) {
        set_message('danger', 'That note does not exist or is not yours.');
        go_to($list_page);
    }
    $note = $saved;
}

// 2. The form was sent: check every value again in PHP, because
//    JavaScript checks can be switched off in the browser.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['title', 'topic', 'notes', 'resource_url'] as $field) {
        $note[$field] = input($_POST, $field);   // keeps what the user typed if there is an error
    }

    if (!verify_csrf(input($_POST, 'csrf_token'))) {
        $errors['form'] = 'The form expired. Please press Save again.';
    }
    if ($note['title'] === '') {
        $errors['title'] = 'Enter a title.';
    } elseif (mb_strlen($note['title']) > 150) {
        $errors['title'] = 'Keep the title within 150 characters.';
    }
    if ($note['topic'] === '') {
        $errors['topic'] = 'Enter a topic.';
    } elseif (mb_strlen($note['topic']) > 100) {
        $errors['topic'] = 'Keep the topic within 100 characters.';
    }
    if ($note['notes'] === '') {
        $errors['notes'] = 'Write the note.';
    } elseif (mb_strlen($note['notes']) > 5000) {
        $errors['notes'] = 'Keep the note within 5000 characters.';
    }
    if ($note['resource_url'] !== '') {
        // Only http and https. This blocks links such as javascript:...
        if (!filter_var($note['resource_url'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $note['resource_url'])) {
            $errors['resource_url'] = 'Enter a full link that starts with https:// or http://.';
        } elseif (strlen($note['resource_url']) > 255) {
            $errors['resource_url'] = 'Keep the link within 255 characters.';
        }
    }

    // Duplicate check: same title in the same topic, ignoring this note itself.
    if (!$errors) {
        $stmt = mysqli_prepare($conn, 'SELECT id FROM materials WHERE title = ? AND topic = ? AND id <> ?');
        mysqli_stmt_bind_param($stmt, 'ssi', $note['title'], $note['topic'], $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $errors['title'] = 'A note with this title already exists in this topic. Use a different title.';
        }
    }

    // 3. Everything is valid: save it.
    if (!$errors) {
        $url = $note['resource_url'] === '' ? null : $note['resource_url'];

        // An admin's new note is approved at once. An admin's edit keeps the
        // old status. Anything a student adds or edits must be reviewed.
        if (is_admin()) {
            $status = $id > 0 ? $saved['status'] : 'approved';
        } else {
            $status = 'pending';
        }

        try {
            if ($id > 0) {
                $stmt = mysqli_prepare($conn, 'UPDATE materials SET title = ?, topic = ?, notes = ?, resource_url = ?, status = ? WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'sssssi', $note['title'], $note['topic'], $note['notes'], $url, $status, $id);
            } else {
                $stmt = mysqli_prepare($conn, 'INSERT INTO materials (title, topic, notes, resource_url, status, created_by) VALUES (?, ?, ?, ?, ?, ?)');
                mysqli_stmt_bind_param($stmt, 'sssssi', $note['title'], $note['topic'], $note['notes'], $url, $status, $my_id);
            }
            mysqli_stmt_execute($stmt);

            $text = $id > 0 ? 'Changes saved.' : 'Note added.';
            if ($status === 'pending') {
                $text .= ' It is waiting for an admin to review it.';
            }
            set_message('success', $text);
            go_to($list_page);   // redirect, so refreshing does not save twice
        } catch (mysqli_sql_exception $error) {
            error_log($error->getMessage());   // details go to the server log, not to the user
            $errors['form'] = 'The note could not be saved. Your text is still here, so try again.';
        }
    }
}

// Topics already used, shown as suggestions while typing.
$result = mysqli_query($conn, "SELECT DISTINCT topic FROM materials WHERE status = 'approved' ORDER BY topic");
$topics = array_column(mysqli_fetch_all($result, MYSQLI_ASSOC), 'topic');

// Small helpers for the HTML below.
function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? 'is-invalid' : '';
}
function error_text(array $errors, string $field): string
{
    return '<div class="invalid-feedback" id="' . $field . '-error">' . e($errors[$field] ?? '') . '</div>';
}

$heading = $id > 0 ? 'Edit note' : 'Add a note';
$page_title = $heading;
include __DIR__ . '/includes/header.php';
?>

<div class="container page page-narrow">
    <?php show_message(); ?>
    <h1 class="h3 ql-title"><?= $heading ?></h1>
    <?php if (!is_admin()): ?>
        <p>An admin reviews each note before other students can see it.</p>
    <?php endif; ?>

    <?php if (isset($errors['form'])): ?>
        <div class="alert alert-danger" role="alert"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <form class="panel" id="material-form" method="post" action="material_form.php<?= $id > 0 ? '?id=' . $id : '' ?>">
        <?= csrf_field() ?>

        <div class="mb-4">
            <label class="form-label" for="title">Title</label>
            <input class="form-control <?= invalid($errors, 'title') ?>" type="text" id="title" name="title"
                   maxlength="150" required aria-describedby="title-error" value="<?= e($note['title']) ?>">
            <?= error_text($errors, 'title') ?>
        </div>

        <div class="mb-4">
            <label class="form-label" for="topic">Topic</label>
            <input class="form-control <?= invalid($errors, 'topic') ?>" type="text" id="topic" name="topic" list="topic-list"
                   maxlength="100" required aria-describedby="topic-help topic-error" value="<?= e($note['topic']) ?>">
            <datalist id="topic-list">
                <?php foreach ($topics as $name): ?>
                    <option value="<?= e($name) ?>"></option>
                <?php endforeach; ?>
            </datalist>
            <?= error_text($errors, 'topic') ?>
            <div class="form-text" id="topic-help">For example: Databases, or HTML forms.</div>
        </div>

        <div class="mb-4">
            <label class="form-label" for="notes">Notes</label>
            <textarea class="form-control <?= invalid($errors, 'notes') ?>" id="notes" name="notes" rows="9"
                      maxlength="5000" required aria-describedby="notes-error"><?= e($note['notes']) ?></textarea>
            <?= error_text($errors, 'notes') ?>
        </div>

        <div class="mb-4">
            <label class="form-label" for="resource_url">Link (optional)</label>
            <input class="form-control <?= invalid($errors, 'resource_url') ?>" type="url" id="resource_url" name="resource_url"
                   maxlength="255" placeholder="https://" aria-describedby="resource_url-error" value="<?= e((string) $note['resource_url']) ?>">
            <?= error_text($errors, 'resource_url') ?>
        </div>

        <button class="btn btn-primary" type="submit"><?= $id > 0 ? 'Save changes' : 'Add note' ?></button>
        <a class="btn btn-link" href="<?= $list_page ?>">Cancel</a>
    </form>
</div>

<script src="assets/js/materials.js" defer></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
