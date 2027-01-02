<?php
require_once __DIR__ . "/quizdb.php";

$user_id = 1; // Temporary user ID for testing
$message = "";

// GET TARGET ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    die("Invalid target ID.");
}

// FETCH TARGET DATA
$stmt = $conn->prepare(
    "SELECT * FROM study_targets
     WHERE id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$target = $result->fetch_assoc();

if (!$target) {
    die("Learning target not found.");
}

// UPDATE TARGET
if (isset($_POST['update_target'])) {

    $subject = trim($_POST['subject']);
    $target_score = filter_input(INPUT_POST, 'target_score', FILTER_VALIDATE_INT);
    $current_score = filter_input(INPUT_POST, 'current_score', FILTER_VALIDATE_INT);
    $target_date = $_POST['target_date'] ?? "";
    $status = $_POST['status'] ?? "";

    $allowed_status = ['pending', 'in_progress', 'completed'];

    if (
        $subject == "" ||
        strlen($subject) > 100 ||
        $target_score === false ||
        $target_score === null ||
        $target_score < 0 ||
        $target_score > 100 ||
        $current_score === false ||
        $current_score === null ||
        $current_score < 0 ||
        $current_score > 100 ||
        $target_date == "" ||
        !in_array($status, $allowed_status)
    ) {
        $message = "Please enter valid target details.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE study_targets
             SET subject = ?,
                 target_score = ?,
                 current_score = ?,
                 target_date = ?,
                 status = ?
             WHERE id = ? AND user_id = ?"
        );

        $stmt->bind_param(
            "siissii",
            $subject,
            $target_score,
            $current_score,
            $target_date,
            $status,
            $id,
            $user_id
        );

        if ($stmt->execute()) {
            header("Location: targets.php");
            exit();
        } else {
            $message = "Unable to update learning target.";
        }
    }

    // Preserve entered values if validation fails
    $target['subject'] = $subject;
    $target['target_score'] = $target_score;
    $target['current_score'] = $current_score;
    $target['target_date'] = $target_date;
    $target['status'] = $status;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Learning Target | QuizLah</title>

<link rel="stylesheet" href="assets/css/design.css">

<style>
body {
    background: #E8F8DC;
    color: #123B75;
    font-family: Arial, sans-serif;
    padding: 25px;
}

.page-header {
    margin-bottom: 25px;
}

.page-header h1 {
    color: #0D47A1;
    font-size: 30px;
    margin-bottom: 8px;
}

.page-header p {
    color: #496584;
}

.panel {
    max-width: 750px;
    margin: 0 auto;
    background: white;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(13,71,161,0.10);
}

.panel-header {
    background: #0D47A1;
    color: white;
    padding: 18px 22px;
    font-size: 20px;
    font-weight: bold;
}

.panel-body {
    padding: 25px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
    color: #123B75;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #D5E3EE;
    border-radius: 8px;
    box-sizing: border-box;
    font-size: 15px;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #1565C0;
}

.button-group {
    display: flex;
    gap: 12px;
    margin-top: 25px;
}

.btn {
    display: inline-block;
    padding: 12px 18px;
    border-radius: 8px;
    font-weight: bold;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-size: 14px;
}

.btn-update {
    background: #1565C0;
    color: white;
}

.btn-update:hover {
    background: #0D47A1;
}

.btn-back {
    background: white;
    color: #1565C0;
    border: 1px solid #1565C0;
}

.message {
    background: #FFF0C2;
    color: #805500;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
}

@media (max-width: 600px) {
    body {
        padding: 15px;
    }

    .button-group {
        flex-direction: column;
    }
}
</style>
</head>

<body>

<div class="page-header">
    <h1>✏️ Edit Learning Target</h1>
    <p>Update your learning goal and track your progress.</p>
</div>

<div class="panel">

    <div class="panel-header">
        Edit Target Details
    </div>

    <div class="panel-body">

        <?php if ($message != ""): ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Subject *</label>
                <input type="text"
                       name="subject"
                       maxlength="100"
                       value="<?php echo htmlspecialchars($target['subject']); ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Target Score (%) *</label>
                <input type="number"
                       name="target_score"
                       min="0"
                       max="100"
                       value="<?php echo htmlspecialchars((string)$target['target_score']); ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Current Score (%) *</label>
                <input type="number"
                       name="current_score"
                       min="0"
                       max="100"
                       value="<?php echo htmlspecialchars((string)$target['current_score']); ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Target Date *</label>
                <input type="date"
                       name="target_date"
                       value="<?php echo htmlspecialchars($target['target_date']); ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Status *</label>

                <select name="status" required>

                    <option value="pending"
                        <?php if ($target['status'] == 'pending') echo 'selected'; ?>>
                        Pending
                    </option>

                    <option value="in_progress"
                        <?php if ($target['status'] == 'in_progress') echo 'selected'; ?>>
                        In Progress
                    </option>

                    <option value="completed"
                        <?php if ($target['status'] == 'completed') echo 'selected'; ?>>
                        Completed
                    </option>

                </select>
            </div>

            <div class="button-group">

                <button type="submit"
                        name="update_target"
                        class="btn btn-update">
                    Update Target
                </button>

                <a href="targets.php"
                   class="btn btn-back">
                    ← Back
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
